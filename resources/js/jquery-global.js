// jQuery has to be on window before Select2's UMD wrapper evaluates,
// otherwise Select2 never attaches itself to $.fn.
import $ from 'jquery';

window.$ = window.jQuery = $;

export default $;
