let appLifecycle;
const initializeApp = () => {
    appLifecycle?.abort();
    const lifecycle = new AbortController();
    appLifecycle = lifecycle;
    const listen = (target, type, callback) => target?.addEventListener(type, callback, {signal: lifecycle.signal});
    document.querySelectorAll('[data-emergency-collapse], [data-emergency-students]').forEach(button => listen(button, 'click', () => {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        if (!panel) return;
        const expanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!expanded));
        panel.hidden = expanded;
        if (button.hasAttribute('data-emergency-collapse')) {
            const icon = document.createElement('i');
            icon.dataset.lucide = expanded ? 'chevron-down' : 'chevron-up';
            icon.setAttribute('aria-hidden', 'true');
            button.replaceChildren(icon);
            window.lucide?.createIcons();
        }
        if (button.hasAttribute('data-emergency-students')) {
            button.querySelector('[data-emergency-open-label]').hidden = !expanded;
            button.querySelector('[data-emergency-close-label]').hidden = expanded;
        }
    }));
    document.querySelectorAll('[data-emergency-view-all]').forEach(button => listen(button, 'click', () => {
        const expanded = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(expanded));
        button.closest('.report-students-panel').querySelectorAll('[data-emergency-extra-student]').forEach(row => row.hidden = !expanded);
        button.querySelector('[data-emergency-open-label]').hidden = expanded;
        button.querySelector('[data-emergency-close-label]').hidden = !expanded;
    }));
    document.querySelectorAll('[data-emergency-close]').forEach(button => listen(button, 'click', () => {
        const panel = button.closest('.emergency-create');
        if (panel) { panel.open = false; panel.querySelector('summary')?.focus(); }
    }));
    document.querySelectorAll('[data-weekly-view-all]').forEach(button => listen(button, 'click', () => {
        const expanded = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(expanded));
        button.closest('.weekly-day-card').querySelectorAll('[data-weekly-extra-row]').forEach(row => row.hidden = !expanded);
        const label = button.querySelector('[data-weekly-view-label]');
        label.dataset.ar = expanded ? 'عرض أقل' : `عرض جميع المشتركات (${button.dataset.count})`;
        label.dataset.en = expanded ? 'Show fewer' : `View all subscribers (${button.dataset.count})`;
        label.textContent = label.dataset[document.documentElement.lang === 'ar' ? 'ar' : 'en'];
    }));
    document.querySelectorAll('[data-active-month]').forEach(select => listen(select, 'change', () => {
        const url = new URL(select.dataset.baseUrl, location.href);
        url.searchParams.set('month', select.value);
        if (window.navigateDashboard) window.navigateDashboard(url.href);
        else location.assign(url.href);
    }));
    document.querySelectorAll('[data-active-student-search]').forEach(input => listen(input, 'input', () => {
        const section = input.closest('[data-active-overview]');
        const query = input.value.trim().toLocaleLowerCase();
        let visible = 0;
        section.querySelectorAll('[data-active-student-row]').forEach(row => {
            row.hidden = !row.dataset.studentQuery.toLocaleLowerCase().includes(query);
            if (!row.hidden) visible++;
        });
        const empty = section.querySelector('[data-active-search-empty]');
        if (empty) empty.hidden = visible > 0;
    }));
    listen(document, 'click', event => {
        const trigger = event.target.closest('[data-subscription-open]');
        if (trigger) document.getElementById(trigger.dataset.subscriptionOpen)?.showModal();
        if (event.target.closest('[data-subscription-close]')) event.target.closest('dialog')?.close();
        if (event.target.matches('dialog.subscription-details-dialog')) {
            const rect = event.target.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) event.target.close();
        }
    });
    const repeat = (callback, delay) => {
        const timer = window.setInterval(() => { if (!document.hidden) callback(); }, delay);
        lifecycle.signal.addEventListener('abort', () => clearInterval(timer), {once: true});
    };
    const replaceWithIcons = (selector, names) => {
        document.querySelectorAll(selector).forEach((element, index) => {
            const icon = document.createElement('i');
            icon.dataset.lucide = names[index] || names[0];
            element.replaceChildren(icon);
        });
    };
    replaceWithIcons('.student-summary-grid .summary-symbol', ['car', 'clock', 'calendar', 'dollar-sign']);
    replaceWithIcons('.student-quick-actions a > span', ['search', 'calendar', 'message-square']);
    replaceWithIcons('.next-trip-date > span', ['calendar']);
    replaceWithIcons('.card-title-row > span', ['bell']);
    replaceWithIcons('.driver-search-input > span', ['search']);
    replaceWithIcons('.driver-no-results > span', ['search']);
    window.lucide?.createIcons();
    const setLanguage = language => {
        const arabic = language === 'ar';
        document.documentElement.lang = language;
        document.documentElement.dir = arabic ? 'rtl' : 'ltr';

        document.querySelectorAll('[data-ar][data-en]').forEach(element => {
            element.textContent = element.dataset[language];
        });

        document.querySelectorAll('[data-placeholder-ar]').forEach(element => {
            element.placeholder = arabic ? element.dataset.placeholderAr : element.dataset.placeholderEn;
        });

        document.querySelectorAll('[data-language-label]').forEach(label => {
            label.textContent = arabic ? 'English' : 'العربية';
        });

        const locale = arabic ? 'ar-SA-u-ca-gregory' : 'en-US';
        const date = iso => new Date(`${iso}T12:00:00`);
        const formatDay = iso => new Intl.DateTimeFormat(locale, {year: 'numeric', month: 'short', day: 'numeric'}).format(date(iso));
        document.querySelectorAll('[data-date-start][data-date-end]').forEach(element => {
            element.textContent = `${formatDay(element.dataset.dateStart)} – ${formatDay(element.dataset.dateEnd)}`;
        });
        document.querySelectorAll('[data-date-month]').forEach(element => {
            element.textContent = new Intl.DateTimeFormat(locale, {year: 'numeric', month: 'long'}).format(date(element.dataset.dateMonth));
        });
        document.querySelectorAll('[data-date-single]').forEach(element => {
            element.textContent = formatDay(element.dataset.dateSingle);
        });

        try {
            localStorage.setItem('siteLanguage', language);
        } catch (_) {
            // Keep language switching usable when browser storage is blocked.
        }
        window.dispatchEvent(new CustomEvent('app:language-change', { detail: { language } }));
    };

    setLanguage(document.documentElement.lang === 'en' ? 'en' : 'ar');
    // The first frame uses the selected language and its local font, rather
    // than painting fallback text and changing the layout a moment later.
    requestAnimationFrame(() => {
        if (!document.documentElement.hasAttribute('data-language-pending')) return;
        document.body.getBoundingClientRect();
        const reveal = () => document.documentElement.removeAttribute('data-language-pending');
        const fallback = setTimeout(reveal, 1500);
        Promise.resolve(document.fonts?.ready).then(() => {
            clearTimeout(fallback);
            requestAnimationFrame(reveal);
        });
    });

    document.querySelectorAll('[data-language-toggle]').forEach(button => {
        listen(button, 'click', () => {
            setLanguage(document.documentElement.lang === 'ar' ? 'en' : 'ar');
        });
    });

    document.querySelectorAll('[data-account-menu]').forEach(menu => {
        const button = menu.querySelector('[data-account-toggle]');
        const dropdown = menu.querySelector('[data-account-dropdown]');
        const close = () => { dropdown.hidden = true; button.setAttribute('aria-expanded', 'false'); };
        listen(button, 'click', () => {
            dropdown.hidden = !dropdown.hidden;
            button.setAttribute('aria-expanded', String(!dropdown.hidden));
        });
        listen(document, 'click', event => { if (!menu.contains(event.target)) close(); });
        listen(document, 'keydown', event => { if (event.key === 'Escape' && !dropdown.hidden) { close(); button.focus(); } });
    });

    document.querySelectorAll('[data-profile-photo-dialog]').forEach(dialog => {
        const toggle = document.querySelector('[data-profile-photo-toggle]');
        const input = dialog.querySelector('[data-profile-photo-input]');
        const update = dialog.querySelector('[data-profile-photo-update]');
        const close = dialog.querySelector('[data-profile-photo-close]');

        listen(toggle, 'click', () => dialog.showModal());
        listen(close, 'click', () => dialog.close());
        listen(update, 'click', () => input.click());
        listen(input, 'change', () => {
            if (input.files.length) input.form.requestSubmit();
        });
        listen(dialog, 'click', event => { if (event.target === dialog) dialog.close(); });
    });

    document.querySelectorAll('[data-edit-toggle]').forEach(button => listen(button, 'click', () => {
        const form = button.dataset.editTarget
            ? document.getElementById(button.dataset.editTarget)
            : button.closest('form') || button.closest('.driver-content')?.querySelector('form');
        if (!form) return;
        form?.querySelectorAll('[data-edit-field]').forEach(field => field.disabled = false);
        const save = form?.querySelector('[data-edit-save]');
        if (save) save.hidden = false;
        const cancel = form.querySelector('[data-edit-cancel]');
        if (cancel) cancel.hidden = false;
        const extra = form?.querySelector('[data-vehicle-edit-extra]');
        if (extra) extra.hidden = false;
        button.hidden = true;
    }));

    document.querySelectorAll('[data-edit-cancel]').forEach(cancel => listen(cancel, 'click', () => {
        const form = cancel.closest('form');
        if (!form) return;
        form.reset();
        form.querySelectorAll('[data-edit-field]').forEach(field => field.disabled = true);
        form.querySelector('[data-edit-save]').hidden = true;
        cancel.hidden = true;
        const extra = form.querySelector('[data-vehicle-edit-extra]');
        if (extra) extra.hidden = true;
        const toggle = document.querySelector(`[data-edit-toggle][data-edit-target="${form.id}"]`) || form.querySelector('[data-edit-toggle]');
        if (toggle) { toggle.hidden = false; toggle.focus(); }
    }));

    document.querySelectorAll('[data-document-upload] input[type="file"]').forEach(input => {
        listen(input, 'change', () => { if (input.files.length) input.form.requestSubmit(); });
    });

    document.querySelectorAll('[data-copy-plate]').forEach(button => {
        listen(button, 'click', async () => {
            if (!button.dataset.copyPlate) return;
            try {
                await navigator.clipboard.writeText(button.dataset.copyPlate);
                button.setAttribute('aria-label', document.documentElement.lang === 'ar' ? 'تم نسخ رقم اللوحة' : 'Plate number copied');
            } catch (_) { /* Clipboard access may be unavailable outside secure contexts. */ }
        });
    });

    document.querySelectorAll('[data-driver-tab]').forEach(button => listen(button, 'click', () => {
        document.querySelectorAll('[data-driver-tab]').forEach(tab => tab.classList.toggle('active', tab === button));
        document.querySelectorAll('[data-driver-panel]').forEach(panel => panel.hidden = panel.dataset.driverPanel !== button.dataset.driverTab);
    }));

    const actionDialog = document.querySelector('[data-action-dialog]');
    if (actionDialog) {
        const title = actionDialog.querySelector('[data-action-dialog-title]');
        const description = actionDialog.querySelector('[data-action-dialog-description]');
        const reason = actionDialog.querySelector('[data-action-dialog-reason]');
        const confirm = actionDialog.querySelector('[data-action-dialog-confirm]');
        const iconContainer = actionDialog.querySelector('.action-dialog-icon');
        let pending = null;
        const copy = {
            request: {
                accept: {title: ['قبول هذا الطلب؟', 'Accept this request?'], description: ['سيتم إشعار الطالب وسيصبح الاشتراك نشطًا.', 'The student will be notified and the subscription will become active.'], button: ['تأكيد القبول', 'Confirm Accept']},
                reject: {title: ['رفض هذا الطلب؟', 'Reject this request?'], description: ['سيتم إشعار الطالب بعدم قبول طلبه.', 'The student will be notified that their request was not accepted.'], button: ['تأكيد الرفض', 'Confirm Reject']}
            },
            cover: {
                accept: {title: ['تأكيد تغطية الرحلة؟', 'Confirm trip coverage?'], description: ['ستلتزم بنقل جميع الطالبات ذهابًا وعودة في التاريخ والمواعيد الموضحة، وسيصل تأكيد للطالبات والسائق الأصلي.', 'You will commit to transporting all students on the round trip at the displayed date and times. The students and original driver will receive confirmation.'], button: ['تأكيد قبول التغطية', 'Confirm coverage']},
                decline: {title: ['تأكيد الاعتذار عن التغطية؟', 'Decline trip coverage?'], description: ['ستُغلق دعوة التغطية لديك فقط. لن يُلغى بلاغ السائق الأصلي، ويمكن للسائقين الآخرين المدعوين قبول الرحلة.', 'Your coverage invitation will close. The original report will not be cancelled, and other invited drivers can still accept the trip.'], button: ['تأكيد الاعتذار', 'Confirm decline']}
            },
            payment: {
                accept: {title: ['قبول هذا الدفع؟', 'Accept this payment?'], description: ['سيتم تسجيل الدفع كمقبول وإضافته إلى سجل المدفوعات.', 'The payment will be marked as accepted and recorded in payment history.'], button: ['تأكيد القبول', 'Confirm Accept']},
                reject: {title: ['رفض هذا الدفع؟', 'Reject this payment?'], description: ['سيتم تسجيل الدفع كمرفوض وإشعار الطالب.', 'The payment will be marked as rejected. The student will be notified.'], button: ['تأكيد الرفض', 'Confirm Reject']}
            }
        };
        const closeDialog = () => { actionDialog.hidden = true; document.body.classList.remove('dialog-open'); pending = null; };
        document.querySelectorAll('form[action*="/driver/requests/"], form[action*="/driver/payments/"], form[data-cover-confirm]').forEach(form => {
            listen(form, 'submit', event => {
                if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
                const button = event.submitter;
                if (!button) return;
                const kind = form.hasAttribute('data-cover-confirm') ? 'cover' : (form.action.includes('/requests/') ? 'request' : 'payment');
                const selected = copy[kind][button.value];
                if (!selected) return;
                event.preventDefault();
                pending = {form, button};
                title.dataset.ar = selected.title[0]; title.dataset.en = selected.title[1];
                description.dataset.ar = selected.description[0]; description.dataset.en = selected.description[1];
                confirm.dataset.ar = selected.button[0]; confirm.dataset.en = selected.button[1];
                [title, description, confirm].forEach(element => element.textContent = element.dataset[document.documentElement.lang === 'en' ? 'en' : 'ar']);
                const negative = ['reject', 'decline'].includes(button.value);
                actionDialog.classList.toggle('reject', negative);
                reason.hidden = !(kind === 'request' && button.value === 'reject');
                reason.value = '';
                const icon = document.createElement('i');
                icon.dataset.lucide = negative ? 'circle-x' : 'circle-check';
                iconContainer.replaceChildren(icon);
                window.lucide?.createIcons();
                actionDialog.hidden = false;
                document.body.classList.add('dialog-open');
                actionDialog.querySelector('[data-action-dialog-cancel]').focus();
            });
        });
        listen(confirm, 'click', () => {
            if (!pending) return;
            const {form, button} = pending;
            let field = form.querySelector('input[name="rejection_reason"]');
            if (!field) { field = document.createElement('input'); field.type = 'hidden'; field.name = 'rejection_reason'; form.append(field); }
            field.value = reason.hidden ? '' : reason.value;
            form.dataset.confirmed = '1';
            closeDialog();
            form.requestSubmit(button);
        });
        listen(actionDialog.querySelector('[data-action-dialog-cancel]'), 'click', closeDialog);
        listen(actionDialog, 'click', event => { if (event.target === actionDialog) closeDialog(); });
        listen(document, 'keydown', event => { if (event.key === 'Escape' && !actionDialog.hidden) closeDialog(); });
    }

    document.querySelectorAll('.emergency-workspace form[action$="/respond"]').forEach(form => {
        listen(form, 'submit', async event => {
            // The existing confirmation dialog handles the first submit.
            if (event.defaultPrevented) return;
            event.preventDefault();
            if (form.dataset.saving) return;
            form.dataset.saving = '1';
            const body = new FormData(form);
            if (event.submitter?.name) body.set(event.submitter.name, event.submitter.value);
            const buttons = [...form.querySelectorAll('button')];
            buttons.forEach(button => button.disabled = true);
            let feedback = form.querySelector('[data-response-feedback]');
            if (!feedback) {
                feedback = document.createElement('p'); feedback.dataset.responseFeedback = '';
                feedback.setAttribute('role', 'alert'); feedback.className = 'field-error'; form.append(feedback);
            }
            const show = (ar, en) => {
                feedback.dataset.ar = ar; feedback.dataset.en = en;
                feedback.textContent = document.documentElement.lang === 'en' ? en : ar;
            };
            feedback.textContent = '';
            try {
                const response = await fetch(form.action, {method: 'POST', body, headers: {'Accept': 'application/json'}, credentials: 'same-origin', signal: lifecycle.signal});
                const data = await response.json();
                if (!response.ok) {
                    const message = Object.values(data.errors || {}).flat()[0] || data.message || '';
                    const parts = message.split(' / ');
                    show(parts[0], parts[1] || parts[0]); return;
                }
                show('تم تسجيل الرد.', 'Response saved.');
                const page = await fetch(location.href, {headers: {'Accept': 'text/html'}, credentials: 'same-origin', signal: lifecycle.signal});
                if (!page.ok) throw new Error('refresh');
                const html = new DOMParser().parseFromString(await page.text(), 'text/html');
                const workspace = html.querySelector('.emergency-workspace');
                if (!workspace || !form.isConnected) return;
                const current = form.closest('.emergency-workspace');
                current.replaceWith(workspace);
                window.initializeApp();
            } catch (error) {
                if (error.name !== 'AbortError') show('تعذر تحديث الحالة. حدّث الصفحة للتحقق قبل المحاولة مجددًا.', 'Could not update the view. Refresh to check the status before trying again.');
            } finally {
                delete form.dataset.saving;
                buttons.forEach(button => button.disabled = false);
            }
        });
    });

    const notificationWidget = document.querySelector('[data-notification-widget]');
    if (notificationWidget) {
        const toggle = notificationWidget.querySelector('[data-notification-toggle]');
        const dropdown = notificationWidget.querySelector('[data-notification-dropdown]');
        const latest = notificationWidget.querySelector('[data-notification-latest]');
        const dot = notificationWidget.querySelector('[data-notification-dot]');
        const closeNotifications = () => { dropdown.hidden = true; toggle.setAttribute('aria-expanded','false'); };
        const positionNotifications = () => {
            if (dropdown.hidden) return;
            const bell = toggle.getBoundingClientRect();
            const viewport = window.visualViewport;
            const width = viewport?.width || document.documentElement.clientWidth;
            const height = viewport?.height || window.innerHeight;
            const offsetX = viewport?.offsetLeft || 0;
            const offsetY = viewport?.offsetTop || 0;
            const rtl = document.documentElement.dir === 'rtl';
            const sideSpace = rtl ? bell.right - offsetX - 12 : offsetX + width - bell.left - 12;
            // Open towards the account controls, as opposed to towards the page content.
            // On narrow phones use the viewport width if that side cannot fit a readable card.
            const panelWidth = Math.min(304, sideSpace >= 180 ? sideSpace : width - 24);
            const left = rtl ? bell.right - panelWidth : bell.left;
            dropdown.style.width = `${panelWidth}px`;
            dropdown.style.left = `${Math.max(offsetX + 12, Math.min(left, offsetX + width - panelWidth - 12))}px`;
            dropdown.style.top = `${bell.bottom + 8}px`;
            dropdown.style.maxHeight = `${Math.max(100, height + offsetY - bell.bottom - 20)}px`;
        };
        let refreshNotificationsBusy = false;
        const refreshNotifications = async () => {
            if (refreshNotificationsBusy || lifecycle.signal.aborted || document.hidden) return;
            refreshNotificationsBusy = true;
            try {
                const response = await fetch(notificationWidget.dataset.notificationUrl, {headers: {'Accept': 'application/json'}, credentials: 'same-origin', signal: lifecycle.signal});
                if (!response.ok) return;
                const data = await response.json();
                dot.hidden = data.unread === 0;
                notificationWidget.dataset.notificationsRefreshedAt = String(Date.now());
                toggle.setAttribute('aria-label', `${data.unread} unread notifications`);
                latest.replaceChildren();
                for (const notice of data.latest) {
                    const row = document.createElement('div'); row.className = `notification-dropdown-row${notice.unread ? ' unread' : ''}`;
                    const heading = document.createElement('strong'); heading.textContent = notice.title;
                    const body = document.createElement('p'); body.textContent = notice.body;
                    if (notice.translations) {
                        for (const [element, field] of [[heading, 'title'], [body, 'body']]) {
                            element.dataset.ar = notice.translations.ar?.[field] || notice[field];
                            element.dataset.en = notice.translations.en?.[field] || notice[field];
                            element.textContent = document.documentElement.lang === 'en' ? element.dataset.en : element.dataset.ar;
                        }
                    }
                    const footer = document.createElement('div'); footer.className = 'notification-preview-footer';
                    const time = document.createElement('small');
                    time.dataset.ar = notice.time_translations?.ar || notice.time;
                    time.dataset.en = notice.time_translations?.en || notice.time;
                    time.textContent = time.dataset[document.documentElement.lang === 'en' ? 'en' : 'ar'];
                    footer.append(time); row.append(heading, body, footer); latest.append(row);
                    if (notice.unread) {
                        const mark = document.createElement('button');
                        mark.type = 'button'; mark.className = 'notification-preview-read';
                        mark.dataset.ar = 'تحديد كمقروء'; mark.dataset.en = 'Mark as read';
                        mark.textContent = document.documentElement.lang === 'en' ? mark.dataset.en : mark.dataset.ar;
                        listen(mark, 'click', async () => {
                            mark.disabled = true;
                            try {
                                const readResponse = await fetch(notificationWidget.dataset.notificationReadUrl, {
                                    method: 'POST', credentials: 'same-origin',
                                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                                    body: JSON.stringify({id: notice.id})
                                });
                                if (!readResponse.ok) throw new Error('Unable to mark notification as read');
                                const result = await readResponse.json();
                                dot.hidden = result.unread === 0;
                                row.classList.remove('unread'); mark.remove();
                                window.dispatchEvent(new Event('activity:badges-changed'));
                                document.querySelector(`[data-mark-read][data-notification-id="${notice.id}"]`)?.closest('.notification-row, .driver-notification')?.classList.remove('unread');
                                document.querySelector(`[data-mark-read][data-notification-id="${notice.id}"]`)?.remove();
                            } catch (_) { mark.disabled = false; }
                        });
                        footer.append(mark);
                    }
                }
                if (!data.latest.length) {
                    const empty = document.createElement('p'); empty.dataset.ar = 'لا توجد إشعارات.'; empty.dataset.en = 'No notifications yet.';
                    empty.textContent = document.documentElement.lang === 'en' ? empty.dataset.en : empty.dataset.ar; latest.append(empty);
                }
                positionNotifications();
            } catch (_) { /* Keep the current state until the next poll. */ } finally { refreshNotificationsBusy = false; }
        };
        listen(toggle, 'click', () => { dropdown.hidden = !dropdown.hidden; toggle.setAttribute('aria-expanded', String(!dropdown.hidden)); if (!dropdown.hidden) { positionNotifications(); refreshNotifications(); } });
        listen(window, 'notifications:changed', refreshNotifications);
        listen(document, 'click', event => { if (!notificationWidget.contains(event.target)) closeNotifications(); });
        listen(dropdown.querySelector('a[href]'), 'click', closeNotifications);
        listen(document, 'keydown', event => { if (event.key === 'Escape' && !dropdown.hidden) { closeNotifications(); toggle.focus(); } });
        listen(window, 'resize', positionNotifications);
        listen(window, 'app:language-change', positionNotifications);
        listen(window.visualViewport, 'resize', positionNotifications);
        document.addEventListener('scroll', positionNotifications, {capture: true, passive: true, signal:lifecycle.signal});
        if (Date.now() - Number(notificationWidget.dataset.notificationsRefreshedAt || 0) >= 5000) refreshNotifications();
        repeat(() => { if (!dropdown.hidden) refreshNotifications(); }, 5000);
    }

    const badgeWidget = document.querySelector('[data-badges-url]');
    if (badgeWidget) {
        const sidebarLinks = [...document.querySelectorAll('.sidebar-nav a[href]')];
        const links = {
            messages: sidebarLinks.find(link => new URL(link.href).pathname.endsWith('/messages')),
            notifications: sidebarLinks.find(link => new URL(link.href).pathname.endsWith('/notifications')),
        };
        let refreshBadgesBusy = false;
        const refreshBadges = async () => {
            if (refreshBadgesBusy || lifecycle.signal.aborted || document.hidden) return;
            refreshBadgesBusy = true;
            try {
                const response = await fetch(badgeWidget.dataset.badgesUrl, {headers: {'Accept': 'application/json'}, credentials: 'same-origin', signal: lifecycle.signal});
                if (!response.ok) return;
                const counts = await response.json();
                badgeWidget.dataset.badgesRefreshedAt = String(Date.now());
                const notificationDot = badgeWidget.querySelector('[data-notification-dot]');
                if (notificationDot) notificationDot.hidden = !Number(counts.notifications);
                for (const [kind, link] of Object.entries(links)) {
                    if (!link) continue;
                    const count = Number(counts[kind]) || 0;
                    let badge = link.querySelector('[data-sidebar-badge]');
                    if (!count) { badge?.remove(); link.removeAttribute('data-unread-count'); continue; }
                    if (!badge) { badge = document.createElement('span'); badge.className = 'sidebar-unread-badge'; badge.dataset.sidebarBadge = kind; link.append(badge); }
                    badge.textContent = count > 99 ? '99+' : String(count);
                    link.dataset.unreadCount = String(count);
                }
            } catch (_) { /* Retry on the next poll. */ } finally { refreshBadgesBusy = false; }
        };
        listen(window, 'notifications:changed', refreshBadges);
        listen(window, 'activity:badges-changed', refreshBadges);
        if (Date.now() - Number(badgeWidget.dataset.badgesRefreshedAt || 0) >= 5000) refreshBadges();
        repeat(refreshBadges, 5000);
    }

    document.querySelectorAll('[data-chat-new]').forEach(widget => {
        const button = widget.querySelector('[data-chat-start-toggle]');
        const picker = widget.querySelector('[data-chat-start-picker]');
        listen(button, 'click', () => { picker.hidden = !picker.hidden; button.setAttribute('aria-expanded', String(!picker.hidden)); });
        listen(document, 'click', event => { if (!widget.contains(event.target)) { picker.hidden = true; button.setAttribute('aria-expanded', 'false'); } });
        listen(document, 'keydown', event => { if (event.key === 'Escape') { picker.hidden = true; button.setAttribute('aria-expanded', 'false'); } });
    });

    const liveChat = document.querySelector('[data-live-chat]');
    if (liveChat) {
        const selectedId = Number(liveChat.dataset.selectedConversation || 0);
        const list = liveChat.querySelector('[data-conversation-list]');
        const messages = liveChat.querySelector('[data-chat-messages]');
        let lastSignature = '';
        let loading = false;
        const refreshChat = async () => {
            if (loading) return;
            loading = true;
            try {
                const url = new URL(liveChat.dataset.chatStateUrl, location.href);
                if (selectedId) url.searchParams.set('conversation', selectedId);
                const response = await fetch(url, {headers: {'Accept': 'application/json'}, credentials: 'same-origin', signal: lifecycle.signal});
                if (!response.ok) return;
                const data = await response.json();
                list.replaceChildren();
                if (selectedId) window.dispatchEvent(new Event('activity:badges-changed'));
                for (const conversation of data.conversations) {
                    const link = document.createElement('a');
                    link.className = `conversation-link${conversation.id === selectedId ? ' active' : ''}`;
                    link.href = `${liveChat.dataset.chatBaseUrl}?conversation=${conversation.id}`;
                    link.dataset.conversationId = conversation.id;
                    const avatar = conversation.photo ? document.createElement('img') : document.createElement('span');
                    if (conversation.photo) { avatar.src = conversation.photo; avatar.alt = ''; }
                    else { avatar.className = 'avatar'; avatar.innerHTML = '<i data-lucide="user"></i>'; }
                    const content = document.createElement('div');
                    const name = document.createElement('strong'); name.textContent = conversation.name;
                    const preview = document.createElement('small'); preview.dir = 'auto'; preview.textContent = conversation.last;
                    content.append(name, preview); link.append(avatar, content);
                    if (conversation.unread) { const count = document.createElement('span'); count.className = 'chat-unread'; count.textContent = conversation.unread; link.append(count); }
                    list.append(link);
                }
                if (!data.conversations.length) {
                    const empty = document.createElement('p'); empty.className = 'chat-empty'; empty.dataset.ar = 'لا توجد محادثات بعد.'; empty.dataset.en = 'No conversations yet.';
                    empty.textContent = document.documentElement.lang === 'en' ? empty.dataset.en : empty.dataset.ar; list.append(empty);
                }
                window.lucide?.createIcons();
                if (messages) {
                    const signature = data.messages.map(message => message.id).join(',');
                    if (signature !== lastSignature) {
                        const nearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 90;
                        messages.replaceChildren();
                        for (const message of data.messages) {
                            const bubble = document.createElement('div'); bubble.className = `chat-bubble ${message.sent ? 'sent' : 'received'}`;
                            const body = document.createElement('div'); body.dir = 'auto'; body.textContent = message.body;
                            const time = document.createElement('time'); time.textContent = message.time;
                            bubble.append(body, time); messages.append(bubble);
                        }
                        if (!lastSignature || nearBottom) messages.scrollTop = messages.scrollHeight;
                        lastSignature = signature;
                    }
                }
            } catch (_) { /* Retry at the next interval. */ } finally { loading = false; }
        };
        const composer = liveChat.querySelector('.chat-composer');
        listen(composer, 'submit', async event => {
            event.preventDefault();
            const input = composer.querySelector('[name="body"]');
            if (!input.value.trim()) return;
            const button = composer.querySelector('button[type="submit"]'); button.disabled = true;
            try {
                const response = await fetch(composer.action, {method: 'POST', body: new FormData(composer), headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
                if (!response.ok) throw new Error('Message could not be sent');
                input.value = ''; await refreshChat(); input.focus();
            } catch (_) { window.alert(document.documentElement.lang === 'en' ? 'Could not send the message. Please try again.' : 'تعذر إرسال الرسالة. حاول مرة أخرى.'); }
            finally { button.disabled = false; }
        });
        refreshChat(); repeat(refreshChat, 3000);
    }

    const menuButton = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-menu]');

    listen(menuButton, 'click', () => {
        const open = menu.classList.toggle('open');
        menuButton.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('menu-open', open);
    });

    menu?.querySelectorAll('a').forEach(link => {
        listen(link, 'click', () => {
            menu.classList.remove('open');
            menuButton?.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('menu-open');
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        listen(button, 'click', () => {
            const input = button.parentElement.querySelector('input');
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.classList.toggle('password-visible', showPassword);
            button.setAttribute('aria-label', showPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        });
    });

    document.querySelectorAll('[data-faq-toggle]').forEach(button => {
        listen(button, 'click', () => {
            const item = button.closest('.faq-item');
            const open = item.classList.toggle('open');
            button.setAttribute('aria-expanded', String(open));
        });
    });

    document.querySelectorAll('.alert').forEach(alert => {
        if (alert.hasAttribute('data-legacy-logout')) {
            listen(alert.querySelector('[data-dismiss]'), 'click', () => alert.remove());
            return;
        }
        alert.setAttribute('data-alert', '');
        let button = alert.querySelector('[data-dismiss]');
        if (!button) {
            const text = document.createElement('span');
            // Keep translated status text separate from the close button.
            ['ar', 'en'].forEach(language => {
                if (alert.dataset[language]) {
                    text.dataset[language] = alert.dataset[language];
                    delete alert.dataset[language];
                }
            });
            while (alert.firstChild) text.append(alert.firstChild);
            alert.append(text);
            button = document.createElement('button');
            button.type = 'button';
            button.textContent = '×';
            button.setAttribute('data-dismiss', '');
            alert.append(button);
        }
        button.setAttribute('aria-label', document.documentElement.lang === 'ar' ? 'إغلاق' : 'Close');
        const close = () => {
            alert.remove();
            const notices = document.querySelector('[data-page-notices]');
            if (notices && !notices.children.length) notices.hidden = true;
        };
        const timer = window.setTimeout(close, 5000);
        lifecycle.signal.addEventListener('abort', () => clearTimeout(timer), {once: true});
        listen(button, 'click', () => { clearTimeout(timer); close(); });
    });

    const notices = document.querySelector('[data-page-notices]');
    if (notices) {
        const main = notices.parentElement;
        const content = main.querySelector('.driver-content, .admin-wrap, .auth-container, .student-page, .student-content, .container');
        const alignNotices = () => {
            if (!content) return;
            const bounds = content.getBoundingClientRect();
            const parentBounds = main.getBoundingClientRect();
            notices.style.width = `${bounds.width}px`;
            notices.style.marginLeft = `${Math.max(0, bounds.left - parentBounds.left - parseFloat(getComputedStyle(main).paddingLeft))}px`;
            notices.style.marginRight = `${Math.max(0, parentBounds.right - bounds.right - parseFloat(getComputedStyle(main).paddingRight))}px`;
        };
        alignNotices();
        listen(window, 'resize', alignNotices);
        if (!notices.children.length) notices.hidden = true;
    }

    document.querySelectorAll('[data-weekly-editor-panel]').forEach(panel => {
        const collapseDailyTimes = () => {
            if (panel.open) {
                const preview = panel.closest('[data-trip-overview]')?.querySelector('.trip-day-preview');
                if (preview) preview.open = false;
            }
        };
        listen(panel, 'toggle', collapseDailyTimes);
        collapseDailyTimes();
    });

    document.querySelectorAll('[data-weekly-trip-form]').forEach(form => {
        const feedback = form.querySelector('[data-weekly-feedback]');
        const showFeedback = (message, success = false) => {
            const parts = String(message).split(' / ');
            feedback.replaceChildren();
            const text = document.createElement('span');
            if (parts.length === 2) {
                text.dataset.ar = parts[0]; text.dataset.en = parts[1];
            }
            text.textContent = parts.length === 2 && document.documentElement.lang === 'en' ? parts[1] : parts[0];
            feedback.append(text);
            feedback.style.color = success ? 'var(--teal, #188b91)' : '';
        };
        listen(form, 'submit', async event => {
            event.preventDefault();
            if (form.dataset.saving) return;
            form.dataset.saving = '1';
            const submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            feedback.replaceChildren();
            try {
                const response = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {'Accept': 'application/json'}, credentials: 'same-origin', signal: lifecycle.signal});
                const data = await response.json();
                if (!response.ok) {
                    showFeedback(Object.values(data.errors || {}).flat().join('\n') || data.message);
                    return;
                }
                showFeedback('تم حفظ مواعيد الرحلة. / Trip times saved.', true);
                // Refresh only the trip card; keep the shell, other content and scroll position.
                try {
                    const page = await fetch(location.href, {headers: {'Accept': 'text/html'}, credentials: 'same-origin', signal: lifecycle.signal});
                    if (!page.ok) return;
                    const html = new DOMParser().parseFromString(await page.text(), 'text/html');
                    const card = html.querySelector('[data-trip-overview]');
                    if (!card || !form.isConnected) return;
                    const note = document.createElement('p');
                    note.setAttribute('role', 'status');
                    note.dataset.ar = 'تم حفظ مواعيد الرحلة.'; note.dataset.en = 'Trip times saved.';
                    note.textContent = note.dataset[document.documentElement.lang === 'en' ? 'en' : 'ar'];
                    card.append(note);
                    form.closest('[data-trip-overview]').replaceWith(card);
                    window.initializeApp();
                } catch (error) { if (error.name === 'AbortError') return; }
            } catch (error) {
                if (error.name !== 'AbortError') showFeedback('تعذر حفظ المواعيد. تحقق من الاتصال وحاول مجددًا. / Could not save the schedule. Check your connection and try again.');
            } finally {
                delete form.dataset.saving;
                submit.disabled = false;
            }
        });
        const mode = form.querySelector('[data-weekly-mode]');
        const shared = form.querySelector('[data-weekly-shared]');
        const custom = form.querySelector('[data-weekly-custom]');
        const customize = form.querySelector('[data-weekly-customize]');
        const sharedStart = form.querySelector('[name=shared_departure]');
        const sharedEnd = form.querySelector('[name=shared_return]');
        const sync = () => {
            const perDay = mode.value === 'per_day';
            shared.hidden = perDay; custom.hidden = !perDay; customize.hidden = perDay;
            [sharedStart, sharedEnd].forEach(input => { input.disabled = perDay; input.required = !perDay; });
            form.querySelectorAll('[data-weekly-day]').forEach(checkbox => {
                const row = form.querySelector(`[data-weekly-row="${checkbox.dataset.weeklyDay}"]`);
                row.hidden = !checkbox.checked;
                row.querySelectorAll('input').forEach(input => { input.disabled = !perDay || !checkbox.checked; input.required = perDay && checkbox.checked; });
            });
        };
        listen(customize, 'click', () => {
            form.querySelectorAll('[data-weekly-row]').forEach(row => {
                const inputs = row.querySelectorAll('input');
                inputs[0].value = sharedStart.value; inputs[1].value = sharedEnd.value;
            });
            mode.value = 'per_day'; sync();
        });
        listen(form.querySelector('[data-weekly-uniform]'), 'click', () => {
            const day = [...form.querySelectorAll('[data-weekly-day]')].find(input => input.checked);
            if (day) {
                const inputs = form.querySelector(`[data-weekly-row="${day.dataset.weeklyDay}"]`).querySelectorAll('input');
                sharedStart.value = inputs[0].value; sharedEnd.value = inputs[1].value;
            }
            mode.value = 'shared'; sync();
        });
        form.querySelectorAll('[data-weekly-day]').forEach(input => listen(input, 'change', sync));
        listen(form.querySelector('[data-weekly-cancel]'), 'click', () => {
            form.reset(); queueMicrotask(sync);
            form.closest('[data-weekly-editor-panel]').open = false;
        });
        sync();
    });

    document.querySelectorAll('[data-trip-day]').forEach(row => {
        const toggle = row.querySelector('[data-trip-day-toggle]');
        const sync = () => {
            row.classList.toggle('is-off', !toggle.checked);
            row.querySelectorAll('input[type="time"]').forEach(input => {
                input.readOnly = !toggle.checked;
                input.required = toggle.checked;
            });
        };
        listen(toggle, 'change', sync);
        sync();
    });

    const registrationForm = document.querySelector('[data-registration-form]');

    document.querySelectorAll('[data-vehicle-profile]').forEach(select=>{
        const seats=select.closest('form')?.querySelector('[data-passenger-seat-input]');
        if(!seats)return;
        const sync=changed=>{
            const count=Number(select.selectedOptions[0]?.dataset.passengerSeats);
            if(!count){seats.max='19';if(changed)seats.value='';return;}
            seats.max=String(count);
            if(changed || !seats.value)seats.value=String(count);
        };
        listen(select,'change',()=>sync(true));sync(false);
        listen(select.form,'reset',()=>queueMicrotask(()=>sync(false)));
    });

    if (registrationForm?.dataset.role === 'driver') {
        const steps = [...registrationForm.querySelectorAll('[data-step]')];
        const circles = [...registrationForm.querySelectorAll('[data-step-circle]')];
        const lines = [...registrationForm.querySelectorAll('.step-indicator i')];
        const backButton = registrationForm.querySelector('[data-step-back]');
        const nextButton = registrationForm.querySelector('[data-step-next]');
        const submitButton = registrationForm.querySelector('[data-step-submit]');
        const subtitle = document.querySelector('[data-registration-subtitle]');
        const authContainer = registrationForm.closest('.auth-container');
        const subtitles = {
            ar: ['المعلومات الشخصية', 'معلومات الخدمة', 'معلومات المركبة', 'وثائق التحقق'],
            en: ['Personal Information', 'Service Information', 'Vehicle Information', 'Verification Documents']
        };
        let currentStep = Number(registrationForm.dataset.initialStep || 0);

        const showStep = step => {
            currentStep = step;
            steps.forEach((section, index) => section.hidden = index !== step);
            circles.forEach((circle, index) => {
                circle.classList.toggle('active', index === step);
                circle.classList.toggle('complete', index < step);
                circle.textContent = index < step ? '✓' : String(index + 1);
            });
            lines.forEach((line, index) => line.classList.toggle('complete', index < step));
            backButton.hidden = step === 0;
            nextButton.hidden = step === steps.length - 1;
            submitButton.hidden = step !== steps.length - 1;
            authContainer?.classList.toggle('step-four-layout', step === 3);
            authContainer?.classList.toggle('step-vehicle-layout',step===2);
            if (subtitle) {
                subtitle.dataset.ar = subtitles.ar[step];
                subtitle.dataset.en = subtitles.en[step];
                subtitle.textContent = subtitles[document.documentElement.lang || 'ar'][step];
            }
        };

        const stepIsValid = () => {
            const fields = [...steps[currentStep].querySelectorAll('input, select, textarea')];
            return fields.every(field => field.reportValidity());
        };

        listen(nextButton, 'click', () => {
            if (stepIsValid()) showStep(Math.min(currentStep + 1, steps.length - 1));
        });
        listen(backButton, 'click', () => showStep(Math.max(currentStep - 1, 0)));
        // Keep file inputs mounted when the server rejects a field: browsers cannot
        // restore selected documents after a full-page validation redirect.
        registrationForm.noValidate = true;
        const status = document.createElement('p');
        status.setAttribute('role', 'alert');
        status.hidden = true;
        registrationForm.append(status);
        const translated = (ar, en) => document.documentElement.lang === 'ar' ? ar : en;
        const rejectedValues = new Map();
        const clearEditedError = event => {
            const field = event.target;
            if (!rejectedValues.has(field) || !field.checkValidity() || rejectedValues.get(field) === field.value) return;
            rejectedValues.delete(field);
            field.removeAttribute('aria-invalid');
            field.closest('.field')?.querySelectorAll('.field-error').forEach(error => error.remove());
            if (!registrationForm.querySelector('[aria-invalid="true"]')) status.hidden = true;
        };
        listen(registrationForm, 'input', clearEditedError);
        listen(registrationForm, 'change', clearEditedError);
        let submitting = false;
        listen(registrationForm, 'submit', async event => {
            event.preventDefault();
            if (submitting) return;
            rejectedValues.clear();
            registrationForm.querySelectorAll('.field-error').forEach(error => error.remove());
            registrationForm.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
            status.hidden = true;
            for (let index = 0; index < steps.length; index++) {
                const invalid = [...steps[index].querySelectorAll('input,select,textarea')].find(field => !field.checkValidity());
                if (invalid) { showStep(index); invalid.reportValidity(); return; }
            }
            const payload = new FormData(registrationForm);
            submitting = true;
            [backButton, nextButton, submitButton].forEach(button => button.disabled = true);
            registrationForm.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(registrationForm.action, {
                    method: 'POST', body: payload, credentials: 'same-origin',
                    headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                });
                const data = await response.json();
                if (response.ok && data.redirect) {
                    window.location.assign(data.redirect);
                    return;
                }
                if (response.status !== 422 || !data.errors) throw new Error('Registration failed');
                let firstField = null;
                let firstStep = steps.length;
                for (const [name, messages] of Object.entries(data.errors)) {
                    const field = registrationForm.elements.namedItem(name);
                    if (!field || !field.closest) continue;
                    const error = document.createElement('span');
                    error.className = 'field-error';
                    error.textContent = name === 'plate_number' && messages[0].includes('already been taken')
                        ? translated('رقم اللوحة مستخدم بالفعل. أدخل رقم لوحة مختلفًا.', 'This plate number is already registered. Enter a different plate number.')
                        : messages[0];
                    field.setAttribute('aria-invalid', 'true');
                    rejectedValues.set(field, field.value);
                    (field.closest('.field') || field.parentElement).append(error);
                    const step = steps.indexOf(field.closest('[data-step]'));
                    if (step >= 0 && step < firstStep) { firstStep = step; firstField = field; }
                }
                status.textContent = translated('صحّح الحقول الموضحة. الملفات التي اخترتها محفوظة في هذه الصفحة.', 'Correct the highlighted fields. Your selected files are still on this page.');
                status.hidden = false;
                if (firstField) { showStep(firstStep); firstField.focus(); }
            } catch (error) {
                status.textContent = translated('تعذر إرسال الطلب. لم تُفقد الملفات المختارة؛ حاول الإرسال مجددًا.', 'Unable to submit. Your selected files are retained; please try again.');
                status.hidden = false;
            } finally {
                submitting = false;
                [backButton, nextButton, submitButton].forEach(button => button.disabled = false);
                registrationForm.removeAttribute('aria-busy');
            }
        });
        showStep(currentStep);
    }

    document.querySelectorAll('[data-file-input]').forEach(input => {
        const field = input.closest('.upload-field');
        if (!field) return;
        const registrationUpload = Boolean(input.closest('[data-registration-form]'));
        const fileName = field.querySelector('[data-file-name]');
        const helper = {ar: fileName?.dataset.ar, en: fileName?.dataset.en, text: fileName?.textContent};
        let previewUrl;
        let pdfLink;
        const clearPreview = () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            field.querySelector('[data-upload-preview]')?.remove();
            pdfLink?.remove();
            pdfLink = null;
            field.classList.remove('has-preview');
        };
        lifecycle.signal.addEventListener('abort', clearPreview, {once: true});
        listen(window, 'pagehide', clearPreview);
        const updateUpload = () => {
            const fileName = field.querySelector('[data-file-name]');
            const selected = input.files?.[0];
            clearPreview();
            field.classList.toggle('has-file', Boolean(selected));
            if (fileName) {
                delete fileName.dataset.ar;
                delete fileName.dataset.en;
                fileName.textContent = selected?.name || helper[document.documentElement.lang] || helper.text || '';
                if (!selected && helper.ar !== undefined && helper.en !== undefined) {
                    fileName.dataset.ar = helper.ar; fileName.dataset.en = helper.en;
                }
            }
            if (!registrationUpload || !selected) return;
            const image = ['image/jpeg', 'image/png'].includes(selected.type);
            const pdf = selected.type === 'application/pdf';
            if (!image && !pdf) return;
            previewUrl = URL.createObjectURL(selected);
            const preview = document.createElement('div');
            preview.dataset.uploadPreview = '';
            preview.className = 'registration-upload-preview';
            if (image) {
                const img = document.createElement('img');
                img.src = previewUrl; img.alt = selected.name;
                preview.append(img);
            } else {
                const badge = document.createElement('span');
                badge.className = 'registration-pdf-badge'; badge.textContent = 'PDF';
                preview.append(badge);
                // Keep the link outside the upload label so opening it never triggers the file picker.
                pdfLink = document.createElement('a');
                pdfLink.className = 'registration-pdf-link';
                pdfLink.href = previewUrl; pdfLink.target = '_blank'; pdfLink.rel = 'noopener noreferrer';
                pdfLink.dataset.ar = 'فتح معاينة PDF'; pdfLink.dataset.en = 'Open PDF preview';
                pdfLink.textContent = pdfLink.dataset[document.documentElement.lang === 'ar' ? 'ar' : 'en'];
                field.after(pdfLink);
            }
            field.classList.add('has-preview');
            field.insertBefore(preview, fileName);
        };
        listen(input, 'change', updateUpload);
        listen(input.form, 'reset', () => queueMicrotask(updateUpload));
        if (input.files?.length) updateUpload();
    });

    const driverSearch = document.querySelector('[data-driver-search]');
    if (driverSearch && driverSearch.querySelector('[data-driver-query]')) {
        const query = driverSearch.querySelector('[data-driver-query]');
        const price = driverSearch.querySelector('[data-price-filter]');
        const rating = driverSearch.querySelector('[data-rating-filter]');
        const sort = driverSearch.querySelector('[data-driver-sort]');
        const results = driverSearch.querySelector('[data-driver-results]');
        const empty = driverSearch.querySelector('[data-driver-empty]');
        const count = driverSearch.querySelector('[data-driver-count]');
        const priceValue = driverSearch.querySelector('[data-price-value]');
        const ratingValue = driverSearch.querySelector('[data-rating-value]');
        const cards = [...driverSearch.querySelectorAll('[data-driver-card]')];

        const applyDriverFilters = () => {
            const language = document.documentElement.lang || 'ar';
            const term = query.value.trim().toLocaleLowerCase(language);
            const visible = cards.filter(card => {
                const text = `${card.dataset[`name${language === 'ar' ? 'Ar' : 'En'}`]} ${card.dataset[`area${language === 'ar' ? 'Ar' : 'En'}`]}`.toLocaleLowerCase(language);
                return text.includes(term) && (card.dataset.price === '' ? price.value === price.max : Number(card.dataset.price) <= Number(price.value)) && Number(card.dataset.rating) >= Number(rating.value);
            });

            visible.sort((a, b) => sort.value === 'price' ? (a.dataset.price === '' ? Infinity : Number(a.dataset.price)) - (b.dataset.price === '' ? Infinity : Number(b.dataset.price)) : sort.value === 'rating' ? Number(b.dataset.rating) - Number(a.dataset.rating) : Number(b.classList.contains('unavailable') ? 0 : 1) - Number(a.classList.contains('unavailable') ? 0 : 1) || Number(b.dataset.rating) - Number(a.dataset.rating));
            cards.forEach(card => card.hidden = !visible.includes(card));
            visible.forEach(card => results.appendChild(card));
            count.textContent = String(visible.length);
            priceValue.textContent = price.value;
            ratingValue.textContent = Number(rating.value) ? `${rating.value}+` : ratingValue.dataset[language];
            empty.hidden = visible.length !== 0;
            results.hidden = visible.length === 0;
            driverSearch.querySelectorAll('[data-clear-driver-filters]').forEach(button => button.hidden = !term && Number(rating.value) === 0 && Number(price.value) === Number(price.max) && sort.value === 'recommended');
        };

        [query, price, rating, sort].forEach(control => listen(control, 'input', applyDriverFilters));
        driverSearch.querySelectorAll('[data-clear-driver-filters]').forEach(button => listen(button, 'click', () => {
            query.value = '';
            price.value = price.max;
            rating.value = '0';
            sort.value = 'recommended';
            applyDriverFilters();
        }));
        applyDriverFilters();
    }

    document.querySelectorAll('[data-schedule-view]').forEach(button => {
        listen(button, 'click', () => {
            document.querySelectorAll('[data-schedule-view]').forEach(item => item.classList.toggle('active', item === button));
            document.querySelectorAll('[data-schedule-panel]').forEach(panel => panel.hidden = panel.dataset.schedulePanel !== button.dataset.scheduleView);
        });
    });

    const notificationPage = document.querySelector('[data-notifications]');
    if (notificationPage) {
        const markRead = async id => {
            const response = await fetch(notificationPage.dataset.notificationReadUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify(id ? {id} : {})
            });
            return response.ok;
        };
        notificationPage.querySelectorAll('[data-mark-read]').forEach(button => listen(button, 'click', async () => {
            if (!await markRead(Number(button.dataset.notificationId))) return;
            button.closest('.notification-row, .driver-notification').classList.remove('unread'); button.remove();
            window.dispatchEvent(new Event('notifications:changed'));
        }));
        listen(notificationPage.querySelector('[data-mark-all]'), 'click', async () => {
            if (!await markRead(null)) return;
            notificationPage.querySelectorAll('.notification-row, .driver-notification').forEach(row => row.classList.remove('unread'));
            notificationPage.querySelectorAll('[data-mark-read]').forEach(button => button.remove());
            window.dispatchEvent(new Event('notifications:changed'));
        });
    }

    const reviewForm = document.querySelector('[data-review-form]');
    if (reviewForm) {
        const stars = [...reviewForm.querySelectorAll('[data-rating-star]')];
        const submit = reviewForm.querySelector('[data-review-submit]');
        const label = reviewForm.querySelector('[data-rating-label]');
        stars.forEach(star => listen(star, 'click', () => {
            const rating = Number(star.dataset.ratingStar);
            stars.forEach(item => item.classList.toggle('active', Number(item.dataset.ratingStar) <= rating));
            reviewForm.querySelector('[data-rating-value]').value = String(rating);
            submit.disabled = false;
            const labels = document.documentElement.lang === 'ar' ? ['', 'ضعيف', 'مقبول', 'جيد', 'جيد جدًا', 'ممتاز'] : ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
            label.textContent = labels[rating];
        }));
    }

    listen(document.querySelector('[data-receipt-input]'), 'change', event => {
        document.querySelector('[data-receipt-submit]').disabled = !event.target.files.length;
    });


    const subscriptionForm = document.querySelector('[data-subscription-form]');
    if (subscriptionForm) {
        const form = subscriptionForm.querySelector('form');
        const steps = [...form.querySelectorAll('[data-request-step]')];
        const dots = [...subscriptionForm.querySelectorAll('[data-request-step-dot]')];
        const back = form.querySelector('[data-request-back]');
        const next = form.querySelector('[data-request-next]');
        const submit = form.querySelector('[data-request-submit]');
        let step = 0;
        const show = value => {
            step = value;
            steps.forEach((section, index) => section.hidden = index !== step);
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === step);
                dot.classList.toggle('complete', index < step);
                dot.textContent = index < step ? '✓' : String(index + 1);
            });
            back.hidden = step === 0;
            next.hidden = step === steps.length - 1;
            submit.hidden = step !== steps.length - 1;
        };
        listen(next, 'click', () => {
            const valid = [...steps[step].querySelectorAll('[required]')].every(field => field.reportValidity());
            if (step === 0 && valid) {
                const start = form.querySelector('[name="start_date"]');
                const end = form.querySelector('[name="end_date"]');
                if (end.value < start.value) { end.setCustomValidity(document.documentElement.lang === 'ar' ? 'نهاية الاشتراك يجب أن تكون بعد بدايته.' : 'End date must follow start date.'); end.reportValidity(); return; }
                end.setCustomValidity('');
            }
            if (step === 1) {
                const rows = [...steps[step].querySelectorAll('.request-schedule > div')];
                const selected = rows.filter(row => row.querySelector('input[type="checkbox"]').checked);
                if (!selected.length) { window.alert(document.documentElement.lang === 'ar' ? 'اختر يومًا واحدًا على الأقل.' : 'Select at least one day.'); return; }
                for (const row of selected) {
                    const pickup = row.querySelector('[name$="[pickup]"]');
                    const arrival = row.querySelector('[name$="[return]"]');
                    if (!pickup.value || !arrival.value || arrival.value <= pickup.value) { window.alert(document.documentElement.lang === 'ar' ? 'تأكد من صحة أوقات الذهاب والعودة.' : 'Check pickup and return times.'); return; }
                }
            }
            if (valid) show(Math.min(step + 1, steps.length - 1));
        });
        listen(back, 'click', () => show(Math.max(0, step - 1)));
        show(0);
    }

    const dashboardButton = document.querySelector('[data-dashboard-toggle]');
    const dashboardMenu = document.querySelector('[data-dashboard-menu]');

    listen(dashboardButton, 'click', () => {
        const open = dashboardMenu.classList.toggle('open');
        dashboardButton.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('sidebar-open', open);
    });
};
window.initializeApp = initializeApp;
document.addEventListener('DOMContentLoaded', initializeApp);
