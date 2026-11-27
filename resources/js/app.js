/**
 * Laris Selalu Rejeki - Thermal Printer Bridge (Bluetooth BLE / USB Cable / Serial / OS Driver)
 * & Instant Struk Receipt Downloader
 */
const STORAGE_KEY = 'lsr_printer_connection';

const BLE_PRINTER_SERVICES = [
    '000018f0-0000-1000-8000-00805f9b34fb',
    '49535343-fe7d-4ae5-8fa9-9fafd205e455',
    '0000ffe0-0000-1000-8000-00805f9b34fb',
    '0000ff00-0000-1000-8000-00805f9b34fb',
    'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
    '0000ae30-0000-1000-8000-00805f9b34fb',
];

function readSavedState() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return { connected: false, mode: null, name: '' };
        }
        const parsed = JSON.parse(raw);
        if (parsed && parsed.connected && parsed.mode) {
            return {
                connected: true,
                mode: String(parsed.mode),
                name: String(parsed.name || ''),
            };
        }
    } catch (_) {
        // Ignore storage read error
    }
    return { connected: false, mode: null, name: '' };
}

function writeSavedState(state) {
    try {
        if (!state.connected) {
            window.localStorage.removeItem(STORAGE_KEY);
        } else {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
                connected: true,
                mode: state.mode,
                name: state.name,
            }));
        }
    } catch (_) {
        // Ignore storage write error
    }
}

function sanitizeAscii(text) {
    return String(text || '')
        .replace(/[^\x20-\x7E]/g, ' ')
        .trim();
}

function formatRupiah(amount) {
    const num = Math.round(Number(amount) || 0);
    return 'Rp ' + num.toLocaleString('id-ID');
}

function formatRow(left, right, width = 32) {
    const l = sanitizeAscii(left);
    const r = sanitizeAscii(right);
    if (l.length + r.length + 1 <= width) {
        return l + ' '.repeat(width - l.length - r.length) + r;
    }
    return l + '\n' + ' '.repeat(Math.max(0, width - r.length)) + r;
}

function buildEscPosBytes(orderData) {
    const encoder = new TextEncoder();
    const parts = [];
    const pushBytes = (...bytes) => parts.push(new Uint8Array(bytes));
    const pushLine = (line = '') => parts.push(encoder.encode(line + '\n'));

    // ESC @ (Initialize), ESC a 1 (Center), ESC E 1 (Bold on)
    pushBytes(0x1b, 0x40);
    pushBytes(0x1b, 0x61, 0x01);
    pushBytes(0x1b, 0x45, 0x01);
    pushLine('LARIS SELALU REJEKI');
    pushBytes(0x1b, 0x45, 0x00);
    pushLine('Jl. Sembako Makmur No. 88');
    pushLine('Telp/WA: 0823-2866-5123');
    pushLine('================================');

    // ESC a 0 (Left)
    pushBytes(0x1b, 0x61, 0x00);
    pushLine(formatRow('No', '#' + (orderData.order_number || '')));
    pushLine(formatRow('Tgl', orderData.created_at || ''));
    pushLine(formatRow('Kasir', orderData.seller_name || 'Menunggu Seller'));
    pushLine(formatRow('Plg', orderData.customer_name || 'Pelanggan'));
    pushLine('--------------------------------');

    const items = Array.isArray(orderData.items) ? orderData.items : [];
    for (const item of items) {
        pushLine(sanitizeAscii(item.name || 'Produk').slice(0, 32));
        pushLine(formatRow(`${item.quantity || 1} x ${formatRupiah(item.unit_price)}`, formatRupiah(item.subtotal)));
    }

    pushLine('--------------------------------');
    pushBytes(0x1b, 0x45, 0x01);
    pushLine(formatRow('TOTAL', formatRupiah(orderData.total_amount)));
    pushBytes(0x1b, 0x45, 0x00);
    pushLine(formatRow('Metode', String(orderData.payment_method || 'CASH').toUpperCase()));

    if (orderData.cash_received !== null && orderData.cash_received !== undefined) {
        pushLine(formatRow('Tunai', formatRupiah(orderData.cash_received)));
        pushLine(formatRow('Kembali', formatRupiah(orderData.cash_change || 0)));
    }

    const statusLabel = orderData.status === 'paid'
        ? 'LUNAS'
        : (orderData.status === 'cancelled' ? 'DIBATALKAN' : 'BELUM LUNAS');
    pushBytes(0x1b, 0x45, 0x01);
    pushLine(formatRow('Status', statusLabel));
    pushBytes(0x1b, 0x45, 0x00);
    pushLine('================================');

    pushBytes(0x1b, 0x61, 0x01);
    pushLine('*** TERIMA KASIH ***');
    pushLine('Simpan struk sebagai bukti sah.');
    pushLine('');
    pushLine('');
    pushLine('');

    // GS V 66 0 (Feed & Cut)
    pushBytes(0x1d, 0x56, 0x42, 0x00);

    const totalLen = parts.reduce((sum, arr) => sum + arr.length, 0);
    const out = new Uint8Array(totalLen);
    let offset = 0;
    for (const arr of parts) {
        out.set(arr, offset);
        offset += arr.length;
    }
    return out;
}

class LsrPrinterManager {
    constructor() {
        const saved = readSavedState();
        this.connected = saved.connected;
        this.mode = saved.mode;
        this.name = saved.name;
        this.bleDevice = null;
        this.bleCharacteristic = null;
        this.usbDevice = null;
        this.usbEndpoint = null;
        this.serialPort = null;
        this.autoReconnectAttempted = false;
    }

    getState() {
        return {
            connected: this.connected,
            mode: this.mode,
            name: this.name,
            hasHardwareHandle: Boolean(this.bleCharacteristic || (this.usbDevice && this.usbEndpoint !== null) || this.serialPort),
        };
    }

    emitChange() {
        window.dispatchEvent(new CustomEvent('lsr-printer-updated', { detail: this.getState() }));
    }

    setConnectedState(mode, name) {
        this.connected = true;
        this.mode = mode;
        this.name = name;
        writeSavedState({ connected: true, mode, name });
        this.emitChange();
    }

    clearConnection() {
        try {
            if (this.bleDevice && this.bleDevice.gatt && this.bleDevice.gatt.connected) {
                this.bleDevice.gatt.disconnect();
            }
        } catch (_) {
            // Ignore BLE disconnect error
        }
        try {
            if (this.usbDevice && this.usbDevice.opened) {
                this.usbDevice.close();
            }
        } catch (_) {
            // Ignore USB close error
        }
        try {
            if (this.serialPort && this.serialPort.readable) {
                this.serialPort.close();
            }
        } catch (_) {
            // Ignore Serial close error
        }

        this.bleDevice = null;
        this.bleCharacteristic = null;
        this.usbDevice = null;
        this.usbEndpoint = null;
        this.serialPort = null;
        this.connected = false;
        this.mode = null;
        this.name = '';
        writeSavedState({ connected: false });
        this.emitChange();
    }

    async autoReconnect() {
        if (this.autoReconnectAttempted || !this.connected) {
            return;
        }
        this.autoReconnectAttempted = true;

        try {
            if (this.mode === 'cable' && navigator.usb && navigator.usb.getDevices) {
                const devices = await navigator.usb.getDevices();
                if (devices.length > 0) {
                    await this.openUsbDevice(devices[0]);
                }
            } else if (this.mode === 'bluetooth' && navigator.bluetooth && navigator.bluetooth.getDevices) {
                const devices = await navigator.bluetooth.getDevices();
                if (devices.length > 0) {
                    await this.openBleDevice(devices[0]);
                }
            }
        } catch (_) {
            // Keep saved printer state as system/ready fallback without breaking page load
        }
    }

    async openBleDevice(device) {
        this.bleDevice = device;
        device.addEventListener('gattserverdisconnected', () => {
            this.bleCharacteristic = null;
        });

        const server = await device.gatt.connect();
        let writable = null;

        for (const uuid of BLE_PRINTER_SERVICES) {
            try {
                const service = await server.getPrimaryService(uuid);
                const chars = await service.getCharacteristics();
                writable = chars.find((c) => c.properties.write || c.properties.writeWithoutResponse);
                if (writable) {
                    break;
                }
            } catch (_) {
                // Try next known thermal printer UUID
            }
        }

        if (!writable && server.getPrimaryServices) {
            const services = await server.getPrimaryServices();
            for (const service of services) {
                const chars = await service.getCharacteristics();
                writable = chars.find((c) => c.properties.write || c.properties.writeWithoutResponse);
                if (writable) {
                    break;
                }
            }
        }

        if (!writable) {
            throw new Error('Karakteristik cetak Bluetooth ESC/POS tidak ditemukan pada perangkat ini.');
        }

        this.bleCharacteristic = writable;
        this.setConnectedState('bluetooth', device.name || 'Bluetooth Printer');
    }

    async connectBluetooth() {
        if (!window.isSecureContext || !navigator.bluetooth) {
            return {
                ok: false,
                unsupported: true,
                message: 'Web Bluetooth membutuhkan browser Chrome/Edge pada HTTPS atau localhost. Gunakan Mode Printer Perangkat jika printer Bluetooth sudah dipairing di HP/PC.',
            };
        }

        try {
            const device = await navigator.bluetooth.requestDevice({
                acceptAllDevices: true,
                optionalServices: BLE_PRINTER_SERVICES,
            });
            await this.openBleDevice(device);
            return {
                ok: true,
                message: `Tersambung ke Bluetooth Print: ${this.name}`,
            };
        } catch (err) {
            if (err && err.name === 'NotFoundError') {
                return { ok: false, cancelled: true, message: 'Pemilihan perangkat Bluetooth dibatalkan.' };
            }
            return {
                ok: false,
                message: err && err.message ? err.message : 'Gagal menyambungkan Bluetooth Print.',
            };
        }
    }

    async openUsbDevice(device) {
        await device.open();
        if (device.configuration === null) {
            await device.selectConfiguration(1);
        }

        let outEndpointNumber = null;
        const interfaces = device.configuration.interfaces || [];

        for (const iface of interfaces) {
            const alt = iface.alternates[0];
            if (!alt) {
                continue;
            }
            const outEp = (alt.endpoints || []).find((ep) => ep.direction === 'out');
            if (outEp) {
                await device.claimInterface(iface.interfaceNumber);
                outEndpointNumber = outEp.endpointNumber;
                break;
            }
        }

        if (outEndpointNumber === null) {
            throw new Error('Port output USB printer tidak ditemukan.');
        }

        this.usbDevice = device;
        this.usbEndpoint = outEndpointNumber;
        this.setConnectedState('cable', device.productName || 'Kabel Print USB');
    }

    async connectCable() {
        if (!window.isSecureContext || (!navigator.usb && !navigator.serial)) {
            return {
                ok: false,
                unsupported: true,
                message: 'Akses langsung Kabel Print USB/Serial hanya aktif di Chrome/Edge pada HTTPS atau localhost. Aktifkan Mode Printer Perangkat jika printer kabel terpasang lewat driver Windows/Android.',
            };
        }

        if (navigator.usb) {
            try {
                const device = await navigator.usb.requestDevice({ filters: [] });
                await this.openUsbDevice(device);
                return {
                    ok: true,
                    message: `Tersambung ke Kabel Print: ${this.name}`,
                };
            } catch (err) {
                if (err && err.name === 'NotFoundError') {
                    return { ok: false, cancelled: true, message: 'Pemilihan perangkat Kabel USB dibatalkan.' };
                }
                if (!navigator.serial) {
                    return {
                        ok: false,
                        message: err && err.message ? err.message : 'Gagal membuka Kabel Print USB.',
                    };
                }
            }
        }

        if (navigator.serial) {
            try {
                const port = await navigator.serial.requestPort();
                await port.open({ baudRate: 9600 });
                this.serialPort = port;
                this.setConnectedState('cable', 'Kabel Print Serial/USB');
                return {
                    ok: true,
                    message: `Tersambung ke Kabel Print: ${this.name}`,
                };
            } catch (err) {
                if (err && err.name === 'NotFoundError') {
                    return { ok: false, cancelled: true, message: 'Pemilihan port Kabel Serial dibatalkan.' };
                }
                return {
                    ok: false,
                    message: err && err.message ? err.message : 'Gagal menyambungkan Kabel Print Serial.',
                };
            }
        }

        return { ok: false, unsupported: true, message: 'Browser tidak mendukung WebUSB / Web Serial.' };
    }

    connectSystemPrinter(label = 'Printer Bluetooth / Kabel Perangkat') {
        this.setConnectedState('system', label);
        return {
            ok: true,
            message: `Mode ${label} aktif. Struk siap langsung di-download & dicetak.`,
        };
    }

    async writeEscPosToHardware(orderData) {
        const bytes = buildEscPosBytes(orderData);

        if (this.mode === 'bluetooth' && this.bleCharacteristic) {
            const chunkSize = 100;
            for (let i = 0; i < bytes.length; i += chunkSize) {
                const chunk = bytes.slice(i, i + chunkSize);
                if (this.bleCharacteristic.properties.writeWithoutResponse) {
                    await this.bleCharacteristic.writeValueWithoutResponse(chunk);
                } else {
                    await this.bleCharacteristic.writeValue(chunk);
                }
            }
            return true;
        }

        if (this.mode === 'cable' && this.usbDevice && this.usbEndpoint !== null) {
            await this.usbDevice.transferOut(this.usbEndpoint, bytes);
            return true;
        }

        if (this.mode === 'cable' && this.serialPort && this.serialPort.writable) {
            const writer = this.serialPort.writable.getWriter();
            try {
                await writer.write(bytes);
            } finally {
                writer.releaseLock();
            }
            return true;
        }

        return false;
    }

    async triggerPdfDownload(downloadUrl, orderNumber) {
        const filename = `struk-${orderNumber || 'transaksi'}.pdf`;

        try {
            const response = await fetch(downloadUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/pdf' },
            });

            if (!response.ok) {
                throw new Error('Gagal mengunduh file struk PDF.');
            }

            const blob = await response.blob();
            const blobUrl = URL.createObjectURL(blob);
            const anchor = document.createElement('a');
            anchor.href = blobUrl;
            anchor.download = filename;
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
            window.setTimeout(() => URL.revokeObjectURL(blobUrl), 2500);
            return true;
        } catch (_) {
            const fallback = document.createElement('a');
            fallback.href = downloadUrl;
            fallback.download = filename;
            document.body.appendChild(fallback);
            fallback.click();
            fallback.remove();
            return true;
        }
    }

    async downloadAndPrint(downloadUrl, orderData) {
        if (!this.connected) {
            return { ok: false, needsConnection: true };
        }

        let printedHardware = false;
        let hardwareNote = '';

        if (this.mode === 'bluetooth' || this.mode === 'cable') {
            try {
                printedHardware = await this.writeEscPosToHardware(orderData);
            } catch (err) {
                hardwareNote = err && err.message ? err.message : 'Printer fisik belum merespons, file PDF tetap diunduh.';
            }
        }

        await this.triggerPdfDownload(downloadUrl, orderData?.order_number);

        return {
            ok: true,
            printedHardware,
            message: printedHardware
                ? `Struk #${orderData?.order_number} berhasil dicetak & langsung di-download!`
                : (hardwareNote
                    ? `Struk #${orderData?.order_number} langsung di-download (${hardwareNote})`
                    : `Struk #${orderData?.order_number} berhasil langsung di-download!`),
        };
    }

    openSystemPrintView(downloadUrl) {
        const sep = downloadUrl.includes('?') ? '&' : '?';
        window.open(`${downloadUrl}${sep}mode=print`, '_blank', 'noopener');
    }
}

window.LsrPrinter = new LsrPrinterManager();

window.lsrHistoryController = function (config = {}) {
    const initial = window.LsrPrinter.getState();

    return {
        printerConnected: initial.connected,
        printerMode: initial.mode,
        printerName: initial.name,
        printerModal: false,
        printerFeedback: '',
        printerFeedbackType: 'info',
        pendingReceipt: null,

        settleModal: false,
        settleOrder: null,
        cashReceived: 0,

        cancelModal: false,
        cancelOrder: null,

        init() {
            window.addEventListener('lsr-printer-updated', (e) => {
                const detail = e.detail || {};
                this.printerConnected = Boolean(detail.connected);
                this.printerMode = detail.mode || null;
                this.printerName = detail.name || '';
            });

            window.LsrPrinter.autoReconnect();

            const autoUrl = config.autoHighlightUrl || this.$el?.dataset?.autoHighlightUrl || null;
            let autoOrder = config.autoHighlightOrder || null;
            if (!autoOrder && this.$el?.dataset?.autoHighlightOrder) {
                try {
                    autoOrder = JSON.parse(this.$el.dataset.autoHighlightOrder);
                } catch (_) {
                    autoOrder = null;
                }
            }

            if (autoUrl && autoOrder && this.printerConnected) {
                const key = 'lsr_auto_dl_' + autoOrder.order_number;
                if (!window.sessionStorage.getItem(key)) {
                    window.sessionStorage.setItem(key, '1');
                    window.setTimeout(() => {
                        window.LsrPrinter.downloadAndPrint(autoUrl, autoOrder)
                            .then((res) => {
                                if (res && res.message) {
                                    this.showFeedback(res.message, 'success');
                                }
                            });
                    }, 350);
                }
            }
        },

        showFeedback(message, type = 'info') {
            this.printerFeedback = message;
            this.printerFeedbackType = type;
        },

        openPrinterModal(pending = null) {
            this.pendingReceipt = pending;
            this.printerFeedback = '';
            this.printerModal = true;
        },

        async connectBluetooth() {
            const res = await window.LsrPrinter.connectBluetooth();
            if (!res.ok) {
                this.showFeedback(res.message, 'error');
                return;
            }
            await this.afterPrinterConnected(res.message);
        },

        async connectCable() {
            const res = await window.LsrPrinter.connectCable();
            if (!res.ok) {
                this.showFeedback(res.message, 'error');
                return;
            }
            await this.afterPrinterConnected(res.message);
        },

        async connectSystemPrinter(modeLabel = 'Printer Bluetooth / Kabel OS') {
            const res = window.LsrPrinter.connectSystemPrinter(modeLabel);
            await this.afterPrinterConnected(res.message);
        },

        async afterPrinterConnected(connectMsg) {
            this.printerModal = false;
            if (this.pendingReceipt) {
                const pending = this.pendingReceipt;
                this.pendingReceipt = null;
                const dlRes = await window.LsrPrinter.downloadAndPrint(pending.url, pending.order);
                this.showFeedback(dlRes.message || connectMsg, 'success');
            } else {
                this.showFeedback(connectMsg, 'success');
            }
        },

        disconnectPrinter() {
            window.LsrPrinter.clearConnection();
            this.showFeedback('Koneksi printer diputuskan.', 'info');
        },

        async handleDownloadReceipt(el) {
            const url = el.dataset.downloadUrl;
            const order = JSON.parse(el.dataset.order || '{}');

            if (!this.printerConnected) {
                this.openPrinterModal({ url, order });
                return;
            }

            const res = await window.LsrPrinter.downloadAndPrint(url, order);
            if (res && res.needsConnection) {
                this.openPrinterModal({ url, order });
                return;
            }
            if (res && res.message) {
                this.showFeedback(res.message, 'success');
            }
        },

        handlePrintReceipt(el) {
            const url = el.dataset.downloadUrl;
            window.LsrPrinter.openSystemPrintView(url);
        },

        openSettleModal(el) {
            const ord = JSON.parse(el.dataset.order || '{}');
            this.settleOrder = ord;
            this.cashReceived = parseFloat(ord.total_amount) || 0;
            this.settleModal = true;
        },

        get settleChange() {
            if (!this.settleOrder) {
                return 0;
            }
            const diff = (parseFloat(this.cashReceived) || 0) - (parseFloat(this.settleOrder.total_amount) || 0);
            return diff >= 0 ? diff : 0;
        },

        get isSettleCashSufficient() {
            if (!this.settleOrder) {
                return false;
            }
            return (parseFloat(this.cashReceived) || 0) >= (parseFloat(this.settleOrder.total_amount) || 0);
        },

        openCancelModal(el) {
            this.cancelOrder = JSON.parse(el.dataset.order || '{}');
            this.cancelModal = true;
        },
    };
};
