/**
 * StudySpot auth front-end helpers (Person 1).
 */
(function () {
  const API_BASE = '../api';

  function showAlert(message, type) {
    const el = document.getElementById('auth-alert');
    if (!el) return;
    el.hidden = false;
    el.dataset.type = type || 'error';
    el.textContent = message;
  }

  function clearAlert() {
    const el = document.getElementById('auth-alert');
    if (!el) return;
    el.hidden = true;
    el.textContent = '';
  }

  function formToObject(form) {
    const data = {};
    const fd = new FormData(form);
    for (const [key, value] of fd.entries()) {
      const input = form.elements.namedItem(key);
      if (input && input.type === 'checkbox') {
        data[key] = true;
        continue;
      }
      data[key] = typeof value === 'string' ? value.trim() : value;
    }
    form.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
      if (!(cb.name in data)) data[cb.name] = false;
    });
    return data;
  }

  async function apiPost(path, body) {
    const res = await fetch(`${API_BASE}/${path}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      credentials: 'same-origin',
      body: JSON.stringify(body),
    });
    let payload = null;
    try {
      payload = await res.json();
    } catch (_) {
      throw new Error('Unexpected server response.');
    }
    if (!res.ok || !payload.ok) {
      throw new Error((payload && payload.error) || 'Request failed.');
    }
    return payload.data;
  }

  function setBusy(form, busy) {
    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = !!busy;
  }

  function bindPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-toggle-password');
        const input = document.getElementById(id);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        const openIcon = btn.querySelector('.ss-eye-open');
        const shutIcon = btn.querySelector('.ss-eye-shut');
        if (openIcon && shutIcon) {
          openIcon.hidden = show;
          shutIcon.hidden = !show;
        }
      });
    });
  }

  function bindSignupForm() {
    const form = document.getElementById('signup-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearAlert();

      const body = formToObject(form);
      if (!body.full_name || !body.student_id || !body.password) {
        showAlert('Please fill in full name, student ID, and password.');
        return;
      }
      if (body.password.length < 8) {
        showAlert('Password must be at least 8 characters.');
        return;
      }
      if (body.password !== body.password_confirm) {
        showAlert('Passwords do not match.');
        return;
      }
      if (!body.agree_terms) {
        showAlert('Please agree to the Terms and Conditions and Privacy Policy.');
        return;
      }
      delete body.password_confirm;
      delete body.agree_terms;

      setBusy(form, true);
      try {
        const data = await apiPost('register.php', body);
        showAlert('Account created. Redirecting…', 'success');
        window.location.href = data.redirect || 'profile.php';
      } catch (err) {
        showAlert(err.message || 'Could not create account.');
        setBusy(form, false);
      }
    });
  }

  function bindLoginForm() {
    const form = document.getElementById('login-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearAlert();

      const body = formToObject(form);
      if (!body.student_id || !body.password) {
        showAlert('Enter your student ID and password.');
        return;
      }

      setBusy(form, true);
      try {
        const data = await apiPost('login.php', body);
        window.location.href = data.redirect || 'profile.php';
      } catch (err) {
        showAlert(err.message || 'Login failed.');
        setBusy(form, false);
      }
    });
  }

  function bindProfileForm() {
    const form = document.getElementById('profile-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearAlert();
      const body = formToObject(form);
      setBusy(form, true);
      try {
        await apiPost('me.php', body);
        showAlert('Profile saved.', 'success');
      } catch (err) {
        showAlert(err.message || 'Could not save profile.');
      } finally {
        setBusy(form, false);
      }
    });
  }

  function bindPreferencesForm() {
    const form = document.getElementById('preferences-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearAlert();
      const body = formToObject(form);
      setBusy(form, true);
      try {
        await apiPost('preferences.php', body);
        showAlert('Preferences saved.', 'success');
      } catch (err) {
        showAlert(err.message || 'Could not save preferences.');
      } finally {
        setBusy(form, false);
      }
    });
  }

  function init() {
    bindPasswordToggles();
    bindSignupForm();
    bindLoginForm();
    bindProfileForm();
    bindPreferencesForm();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.StudySpotAuth = {
    bindPasswordToggles,
    bindSignupForm,
    bindLoginForm,
    bindProfileForm,
    bindPreferencesForm,
  };
})();
