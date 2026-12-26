import './bootstrap';

import Alpine from 'alpinejs';
import { Html5Qrcode } from 'html5-qrcode';
import QRCode from 'qrcode';
import { registerSW } from 'virtual:pwa-register';
import * as OfflineQueue from './offline-queue';
import dashboardLive from './dashboard-live';

window.Alpine = Alpine;
window.Html5Qrcode = Html5Qrcode;
window.QRCode = QRCode;
window.OfflineQueue = OfflineQueue;

Alpine.data('dashboardLive', dashboardLive);

registerSW({ immediate: true });

Alpine.start();
