import { api } from '../api';
import { onSubmit, toast } from '../ui';

onSubmit(document.getElementById('profileForm'), async (data) => {
    await api('PUT', '/auth/profile', data);
    toast('Profil berhasil disimpan.');
    setTimeout(() => location.reload(), 800);
});

const passwordForm = document.getElementById('passwordForm');
onSubmit(passwordForm, async (data) => {
    await api('PUT', '/auth/password', data);
    passwordForm.reset();
    toast('Password berhasil diubah.');
});
