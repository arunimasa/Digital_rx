import './bootstrap';

import Alpine from 'alpinejs';
import rxForm from './rx-form';

window.Alpine = Alpine;
Alpine.data('rxForm', rxForm);

Alpine.start();
