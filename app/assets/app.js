import './stimulus_bootstrap.js';
import './styles/app.css';

document.addEventListener('turbo:frame-missing', (event) => {
    const { response, visit } = event.detail;

    if (response.ok && !response.redirected) {
        console.warn(`Response from ${response.url} has no <turbo-frame id="${event.target.id}">`);
    }

    event.preventDefault();
    visit(response);
});
