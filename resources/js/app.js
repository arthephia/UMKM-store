import './bootstrap';

import Alpine from 'alpinejs';
import { productPage, quickView } from './variant-picker';

window.Alpine = Alpine;

Alpine.data('productPage', productPage);
Alpine.data('quickView', quickView);

Alpine.start();
