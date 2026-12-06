import './bootstrap';

import Alpine from 'alpinejs';
import rxForm from './rx-form';
import notifyBell from './notify-bell';
import bookForm from './book-form';

window.Alpine = Alpine;
Alpine.data('rxForm', rxForm);
Alpine.data('notifyBell', notifyBell);
Alpine.data('bookForm', bookForm);

Alpine.start();
