import { api, csrfCookie } from '../api';
import { onSubmit } from '../ui';

const form = document.getElementById('authForm');

onSubmit(form, async (data) => {
    await csrfCookie();
    if (form.dataset.action === 'login') data.remember = form.elements.remember.checked;
    await api('POST', `/auth/${form.dataset.action}`, data);
    location.href = '/';
});
