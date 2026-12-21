import Alpine from 'alpinejs';
import { repeater } from './repeater.js';

Alpine.data('repeater', repeater);
window.UikitRepeater = repeater;

// UIkit theme JavaScript
import UIkit from 'uikit';
import Icons from 'uikit/dist/js/uikit-icons';

// UIkit CSS - MUST import before custom CSS
import 'uikit/dist/css/uikit.css';
import '@css/admin.scss';

// Import notification handler
import '@js/notifications.js';

// Import admin navigation functionality
import '@js/admin/nav.js';
// Import admin list table functionality
import '@js/admin/list-table.js';
import '@js/admin/tom-select.js';

// Load UIkit icons
UIkit.use(Icons);
// Grid Four (CC0) https://www.svgrepo.com/svg/387703/grid-four
UIkit.icon.add('grid-four', `<svg width="20" height="20" viewBox="0 0 48 48" fill="none"
    stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
    <rect x="4" y="4" width="40" height="40"/>
    <path d="M24 4V44M4 24H44"/>
</svg>`);

// Make UIkit globally available
window.UIkit = UIkit;
window.Alpine = Alpine;

// Don't start Alpine yet - let it start after all components are loaded
// Alpine.start() will be called automatically when DOM is ready
// or manually started in page-specific scripts after component registration

export default UIkit;
