import './bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
// import './styles/app.css';
import './styles/global.scss';
import './styles/main.less';

global.jQuery = global.$ = require('jquery');
require('@fortawesome/fontawesome-free/css/all.min.css');
require('bootstrap');

$(function () {
    $('[data-toggle="tooltip"]').tooltip()
})