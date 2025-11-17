/**
 * Medicine Reminder System
 * Background service that monitors medicine schedules and shows notifications
 */

class MedicineReminderSystem {
    constructor() {
        this.checkInterval = 30000; // Check every 30 seconds to catch reminders at exact scheduled time
        this.intervalId = null;
        this.notificationQueue = [];
        this.shownNotifications = new Set();
        this.snoozedReminders = new Map();
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        this.isInitialized = false;
        this.audioElement = null;

        // Snooze configuration
        this.snoozeConfig = {
            intervals: [5, 10, 15, 30], // minutes for each snooze level
            maxSnoozes: 4,
            criticalThreshold: 3
        };

        this.init();
    }

    /**
     * Initialize the reminder system
     */
    init() {
        if (this.isInitialized) return;

        console.log('Initializing Medicine Reminder System...');

        // Load persisted data from localStorage
        this.loadPersistedData();

        // Start background checking
        this.startBackgroundCheck();

        // Set up page visibility change handling
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                // Page became visible, check for reminders immediately
                this.checkReminders();
            }
        });

        // Handle page unload to persist data
        window.addEventListener('beforeunload', () => {
            this.persistData();
        });

        this.isInitialized = true;
        console.log('Medicine Reminder System initialized successfully');
    }

    /**
     * Start the background reminder checking
     */
    startBackgroundCheck() {
        console.log('Starting background reminder check...');
        
        // Stop any existing interval first
        if (this.intervalId) {
            clearInterval(this.intervalId);
        }

        // Check immediately on start
        this.checkReminders();

        // Then check every 30 seconds
        this.intervalId = setInterval(() => {
            this.checkReminders();
        }, this.checkInterval);
        
        console.log('Background check started successfully');
    }

    /**
     * Stop the background checking
     */
    stopBackgroundCheck() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
    }

    /**
     * Check for new reminders from the server
     */
    async checkReminders() {
        try {
            console.log('Checking for reminders...');
            
            const response = await fetch('/medicines/reminders', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();
            console.log('Reminders received:', {
                upcoming: data.upcoming.length,
                overdue: data.overdue.length,
                timestamp: data.timestamp
            });
            
            this.processReminders(data.upcoming, data.overdue);

        } catch (error) {
            console.error('Error checking reminders:', error);
            // Don't show user-facing error for background checks
        }
    }

    /**
     * Process upcoming and overdue reminders
     */
    processReminders(upcoming, overdue) {
        const allReminders = [...upcoming, ...overdue];
        
        console.log(`Processing ${allReminders.length} reminders...`);

        allReminders.forEach(reminder => {
            const reminderKey = `${reminder.id}_${reminder.scheduled_time}`;

            // Skip if already shown in this session
            if (this.shownNotifications.has(reminderKey)) {
                console.log(`Skipping reminder ${reminderKey} - already shown`);
                return;
            }

            // Skip if currently snoozed
            if (this.isSnoozed(reminderKey)) {
                console.log(`Skipping reminder ${reminderKey} - snoozed`);
                return;
            }

            // Check if reminder was already handled (marked as taken)
            if (this.wasReminderHandled(reminder)) {
                console.log(`Skipping reminder ${reminderKey} - already handled`);
                this.shownNotifications.add(reminderKey);
                return;
            }

            console.log(`Adding reminder ${reminderKey} to queue`);
            // Add to notification queue
            this.addToNotificationQueue(reminder);
        });
    }

    /**
     * Add reminder to notification queue
     */
    addToNotificationQueue(reminder) {
        const reminderKey = `${reminder.id}_${reminder.scheduled_time}`;

        // Prevent duplicate notifications
        if (this.notificationQueue.some(item => item.key === reminderKey)) {
            console.log(`Reminder ${reminderKey} already in queue`);
            return;
        }

        const queueItem = {
            ...reminder,
            key: reminderKey,
            priority: this.calculatePriority(reminder),
            addedAt: new Date()
        };

        this.notificationQueue.push(queueItem);

        // Sort by priority (overdue > immediate > upcoming)
        this.notificationQueue.sort((a, b) => b.priority - a.priority);

        console.log(`Reminder ${reminderKey} added to queue with priority ${queueItem.priority}`);

        // Show notification immediately for all reminders at scheduled time
        // Since backend now only returns reminders at exact scheduled time
        console.log(`Showing notification for ${reminderKey} immediately`);
        this.showNotification(queueItem);
    }

    /**
     * Calculate notification priority
     */
    calculatePriority(reminder) {
        if (reminder.type === 'overdue') {
            return reminder.minutes_overdue > 60 ? 5 : 4; // Very overdue gets highest priority
        }

        // All upcoming reminders at scheduled time get immediate priority
        return 3; // immediate priority for all scheduled reminders
    }

    /**
     * Show notification for a reminder
     */
    showNotification(reminder) {
        const reminderKey = reminder.key;

        console.log(`Showing notification for reminder: ${reminderKey}`);

        // Mark as shown
        this.shownNotifications.add(reminderKey);

        // Remove from queue
        this.notificationQueue = this.notificationQueue.filter(item => item.key !== reminderKey);

        // Play audio alert
        this.playAudioAlert();

        // Create and show the SweetAlert modal
        this.createSweetAlertModal(reminder);
    }

    /**
     * Create SweetAlert modal for reminder
     */
    createSweetAlertModal(reminder) {
        const isOverdue = reminder.type === 'overdue';
        const isCritical = this.isCriticalReminder(reminder.key);
        const snoozeCount = this.getSnoozeCount(reminder.key);

        // Determine icon and color scheme
        let icon = 'info';
        let confirmButtonColor = '#007bff';

        if (isCritical) {
            icon = 'warning';
            confirmButtonColor = '#fd7e14';
        } else if (isOverdue) {
            icon = 'warning';
            confirmButtonColor = '#dc3545';
        }

        // Create custom HTML content
        const htmlContent = `
            <div class="sweet-alert-medicine-content">
                <div class="medicine-header">
                    <div class="medicine-icon">
                        <i class="fas fa-pills"></i>
                    </div>
                    <div class="medicine-info">
                        <h4 class="medicine-name">${reminder.medicine_name}</h4>
                        <div class="medicine-details">
                            <span class="dosage">${reminder.dosage}</span> •
                            <span class="frequency">${reminder.frequency}</span>
                        </div>
                    </div>
                </div>

                <div class="time-info">
                    <div class="scheduled-time">
                        <i class="far fa-clock"></i>
                        Scheduled: ${reminder.formatted_time}
                    </div>
                    ${isOverdue ?
                        `<div class="overdue-indicator">
                            <i class="fas fa-exclamation-triangle"></i>
                            ${reminder.minutes_overdue} minutes overdue
                        </div>` :
                        `<div class="time-remaining">
                            <i class="fas fa-bell"></i>
                            It's time to take your medicine!
                        </div>`
                    }
                </div>

                ${reminder.notes ? `
                    <div class="medicine-notes">
                        <i class="far fa-sticky-note"></i>
                        ${reminder.notes}
                    </div>
                ` : ''}

                ${isCritical ? `
                    <div class="critical-warning">
                        <i class="fas fa-exclamation-circle"></i>
                        Critical Reminder - Please take immediately!
                    </div>
                ` : ''}

                ${snoozeCount > 0 ? `
                    <div class="snooze-info">
                        <small>Snoozed ${snoozeCount} time${snoozeCount > 1 ? 's' : ''}</small>
                    </div>
                ` : ''}
            </div>
        `;

        // Create the snooze buttons for the footer
        const snoozeButtonsHtml = this.getSnoozeButtons(reminder);

        // Show SweetAlert with built-in buttons
        Swal.fire({
            title: isCritical ? '🚨 Critical Medicine Reminder!' : isOverdue ? '⚠️ Medicine Reminder' : '💊 Medicine Reminder',
            html: htmlContent,
            icon: icon,
            showConfirmButton: true,
            confirmButtonText: '<i class="fas fa-check"></i> Mark as Taken',
            showCancelButton: true,
            cancelButtonText: '<i class="fas fa-calendar-alt"></i> View Schedule',
            showCloseButton: true,
            allowOutsideClick: false,
            allowEscapeKey: true,
            customClass: {
                popup: 'medicine-reminder-popup',
                closeButton: 'medicine-reminder-close'
            },
            footer: snoozeButtonsHtml ? `<div class="snooze-footer">${snoozeButtonsHtml}</div>` : null,
            didOpen: (popup) => {
                // Store reminder data for use in button handlers
                popup._reminderData = reminder;

                // Attach event listeners to snooze buttons in footer
                this.attachSnoozeButtonListeners(popup, reminder);

                // Ensure modal doesn't block interactions
                popup.style.pointerEvents = 'auto';
                popup.style.userSelect = 'auto';
            },
            willClose: () => {
                // Stop audio when modal closes
                this.stopAudioAlert();
            }
        }).then((result) => {
            // Handle SweetAlert button clicks
            if (result.isConfirmed) {
                // Mark as Taken clicked
                console.log('Mark as Taken clicked via SweetAlert confirm button');
                this.markAsTaken(reminder.id, `${reminder.id}_${reminder.scheduled_time}`);
            } else if (result.isDismissed) {
                if (result.dismiss === Swal.DismissReason.cancel) {
                    // View Schedule clicked
                    console.log('View Schedule clicked via SweetAlert cancel button');
                    this.viewSchedule(reminder.medicine_id);
                }
            }
        });
    }

    /**
     * Play audio alert
     */
    playAudioAlert() {
        try {
            console.log('Attempting to play audio alert...');
            
            // Stop any existing audio first
            this.stopAudioAlert();

            // Create audio element with full path
            this.audioElement = new Audio('/assets/images/alarm.mp3');
            this.audioElement.loop = true;
            this.audioElement.volume = 0.7;
            this.audioElement.preload = 'auto';

            // Add event listeners for debugging
            this.audioElement.addEventListener('canplay', () => {
                console.log('Audio can play');
            });

            this.audioElement.addEventListener('playing', () => {
                console.log('Audio is playing');
            });

            this.audioElement.addEventListener('error', (e) => {
                console.error('Audio error:', e);
                console.error('Audio src:', this.audioElement.src);
            });

            // Play the audio with error handling
            const playPromise = this.audioElement.play();

            if (playPromise !== undefined) {
                playPromise.then(() => {
                    console.log('✅ Audio alert started successfully');
                }).catch(error => {
                    console.warn('⚠️ Audio playback failed (may require user interaction):', error.name);
                    
                    // Try to play on next user interaction
                    const playOnInteraction = () => {
                        if (this.audioElement && this.audioElement.paused) {
                            this.audioElement.play()
                                .then(() => console.log('✅ Audio started after user interaction'))
                                .catch(e => console.error('❌ Still failed:', e));
                        }
                        document.removeEventListener('click', playOnInteraction);
                        document.removeEventListener('touchstart', playOnInteraction);
                    };
                    
                    document.addEventListener('click', playOnInteraction, { once: true });
                    document.addEventListener('touchstart', playOnInteraction, { once: true });
                });
            }
        } catch (error) {
            console.error('Error creating audio alert:', error);
        }
    }

    /**
     * Stop audio alert
     */
    stopAudioAlert() {
        if (this.audioElement) {
            try {
                this.audioElement.pause();
                this.audioElement.currentTime = 0;
                this.audioElement.src = '';
                console.log('Audio alert stopped');
            } catch (error) {
                console.error('Error stopping audio:', error);
            } finally {
                this.audioElement = null;
            }
        }
    }

    /**
     * Get snooze buttons for SweetAlert
     */
    getSnoozeButtons(reminder) {
        const snoozeCount = this.getSnoozeCount(reminder.key);
        const maxSnoozes = this.snoozeConfig.maxSnoozes;

        if (snoozeCount >= maxSnoozes) {
            return '<div class="snooze-disabled">Maximum snoozes reached</div>';
        }

        const intervals = this.snoozeConfig.intervals;
        const availableIntervals = intervals.slice(0, Math.max(2, maxSnoozes - snoozeCount + 1));

        return availableIntervals.map(interval => `
            <button class="swal2-styled snooze-btn" data-action="snooze" data-minutes="${interval}" data-reminder-key="${reminder.key}">
                <i class="fas fa-clock"></i> Snooze ${interval}min
            </button>
        `).join('');
    }

    /**
     * Attach event listeners to snooze buttons in SweetAlert footer
     */
    attachSnoozeButtonListeners(popup, reminder) {
        // Find snooze buttons in the footer
        const snoozeButtons = popup.querySelectorAll('.snooze-footer [data-action="snooze"]');
        console.log(`Found ${snoozeButtons.length} snooze buttons in footer`);

        snoozeButtons.forEach((btn, index) => {
            console.log(`Attaching listener to footer snooze button ${index + 1}`);
            const cleanSnoozeBtn = btn.cloneNode(true);
            btn.parentNode.replaceChild(cleanSnoozeBtn, btn);

            cleanSnoozeBtn.addEventListener('click', (e) => {
                console.log(`Footer snooze button ${index + 1} clicked`);
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                const minutes = parseInt(cleanSnoozeBtn.getAttribute('data-minutes'));
                const reminderKey = cleanSnoozeBtn.getAttribute('data-reminder-key');
                // Pass the full reminder data for re-showing after snooze
                this.snoozeReminder(reminderKey, minutes, reminder);
            });

            cleanSnoozeBtn.addEventListener('mousedown', (e) => {
                e.preventDefault();
                e.stopPropagation();
            });
        });
    }

    /**
     * Attach event listeners to buttons after SweetAlert modal opens (legacy method)
     */
    attachButtonEventListeners(popup, reminder) {
        console.log('Attaching button event listeners...');

        // Use setTimeout to ensure DOM is fully rendered
        setTimeout(() => {
            // Mark as Taken button
            const markTakenBtn = popup.querySelector('[data-action="mark-taken"]');
            if (markTakenBtn) {
                console.log('Found mark taken button, attaching listener');
                console.log('Button element:', markTakenBtn);
                console.log('Button attributes:', {
                    'data-medicine-time-id': markTakenBtn.getAttribute('data-medicine-time-id'),
                    'data-reminder-key': markTakenBtn.getAttribute('data-reminder-key')
                });

                // Remove any existing listeners first (clear all click listeners)
                const cleanMarkTakenBtn = markTakenBtn.cloneNode(true);
                markTakenBtn.parentNode.replaceChild(cleanMarkTakenBtn, markTakenBtn);

                // Add new listeners to the clean button
                cleanMarkTakenBtn.addEventListener('click', (e) => {
                    console.log('Mark taken button clicked - event fired!');
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    const medicineTimeId = cleanMarkTakenBtn.getAttribute('data-medicine-time-id');
                    const reminderKey = cleanMarkTakenBtn.getAttribute('data-reminder-key');
                    console.log('Calling markAsTaken with:', medicineTimeId, reminderKey);
                    this.markAsTaken(medicineTimeId, reminderKey);
                });

                cleanMarkTakenBtn.addEventListener('mousedown', (e) => {
                    console.log('Mark taken button mousedown');
                    e.preventDefault();
                    e.stopPropagation();
                });

                console.log('Mark taken button event listeners attached successfully');
            } else {
                console.error('Mark taken button not found in popup');
                console.log('Available buttons in popup:', popup.querySelectorAll('button'));
            }

            // View Schedule button
            const viewScheduleBtn = popup.querySelector('[data-action="view-schedule"]');
            if (viewScheduleBtn) {
                console.log('Found view schedule button, attaching listener');
                const cleanViewScheduleBtn = viewScheduleBtn.cloneNode(true);
                viewScheduleBtn.parentNode.replaceChild(cleanViewScheduleBtn, viewScheduleBtn);

                cleanViewScheduleBtn.addEventListener('click', (e) => {
                    console.log('View schedule button clicked');
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    const medicineId = cleanViewScheduleBtn.getAttribute('data-medicine-id');
                    this.viewSchedule(medicineId);
                });
                cleanViewScheduleBtn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                });
            } else {
                console.error('View schedule button not found');
            }

            // Snooze buttons
            const snoozeButtons = popup.querySelectorAll('[data-action="snooze"]');
            console.log(`Found ${snoozeButtons.length} snooze buttons`);
            snoozeButtons.forEach((btn, index) => {
                console.log(`Attaching listener to snooze button ${index + 1}`);
                const cleanSnoozeBtn = btn.cloneNode(true);
                btn.parentNode.replaceChild(cleanSnoozeBtn, btn);

                cleanSnoozeBtn.addEventListener('click', (e) => {
                    console.log(`Snooze button ${index + 1} clicked`);
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    const minutes = parseInt(cleanSnoozeBtn.getAttribute('data-minutes'));
                    const reminderKey = cleanSnoozeBtn.getAttribute('data-reminder-key');
                    // Pass the full reminder data for re-showing after snooze
                    this.snoozeReminder(reminderKey, minutes, reminder);
                });
                cleanSnoozeBtn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                });
            });

            // Ensure all buttons are clickable and have proper styling
            const allButtons = popup.querySelectorAll('.sweet-alert-actions button');
            console.log(`Ensuring ${allButtons.length} buttons are clickable`);
            allButtons.forEach((button, index) => {
                button.style.pointerEvents = 'auto';
                button.style.cursor = 'pointer';
                button.style.position = 'relative';
                button.style.zIndex = '10001';
                button.style.userSelect = 'none';
                button.setAttribute('tabindex', '0');
                console.log(`Button ${index + 1} styled and made clickable`);
            });
        }, 50);
    }


    /**
     * Mark medicine as taken
     */
    async markAsTaken(medicineTimeId, reminderKey) {
        console.log(`Marking medicine ${medicineTimeId} as taken...`);
        console.log('CSRF Token:', this.csrfToken);

        try {
            // Show loading state in SweetAlert
            Swal.update({
                title: '⏳ Updating...',
                html: 'Please wait while we mark your medicine as taken.',
                showConfirmButton: false,
                showCancelButton: false,
                allowOutsideClick: false
            });

            console.log('Making AJAX request to update status...');
            console.log('Request URL:', `/medicines/${medicineTimeId}/update-status`);
            console.log('Request body:', JSON.stringify({ status: 'Taken' }));

            const response = await fetch(`/medicines/${medicineTimeId}/update-status`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    status: 'Taken'
                }),
                credentials: 'same-origin'
            });

            console.log('Response received:', response.status);

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();
            console.log('Response data:', result);

            if (result.success) {
                console.log('Medicine marked as taken successfully!');
                this.showSuccessMessage('Medicine marked as taken successfully!');
                this.clearSnoozeData(reminderKey);

                // Close SweetAlert modal
                Swal.close();

                // Stop audio
                this.stopAudioAlert();

                // Refresh the page data if we're on a medicine-related page
                if (window.location.pathname.includes('/medicines') ||
                    window.location.pathname.includes('/dashboard')) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                }
            } else {
                throw new Error(result.message || 'Failed to update status');
            }

        } catch (error) {
            console.error('Error marking medicine as taken:', error);
            this.showErrorMessage('Failed to mark medicine as taken. Please try again.');

            // Revert SweetAlert back to normal state on error
            Swal.update({
                title: 'Error',
                text: 'Failed to update medicine status. Please try again.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    }

    /**
     * Snooze reminder
     */
    snoozeReminder(reminderKey, minutes, reminderData = null) {
        const snoozeUntil = new Date(Date.now() + minutes * 60 * 1000);
        const snoozeData = {
            count: this.getSnoozeCount(reminderKey) + 1,
            snoozedUntil: snoozeUntil.toISOString(),
            lastSnoozeMinutes: minutes,
            reminderData: reminderData // Store reminder data for re-showing
        };

        this.snoozedReminders.set(reminderKey, snoozeData);
        
        // CRITICAL FIX: Remove from shownNotifications so it can be shown again after snooze expires
        this.shownNotifications.delete(reminderKey);
        
        this.persistData();

        console.log(`Reminder ${reminderKey} snoozed for ${minutes} minutes until ${snoozeUntil.toLocaleTimeString()}`);
        this.showSuccessMessage(`Reminder snoozed for ${minutes} minutes`);

        // Close SweetAlert modal
        Swal.close();

        // Stop audio
        this.stopAudioAlert();
        
        // Set a timer to check for the snoozed reminder when it expires
        this.scheduleSnoozeCheck(reminderKey, minutes * 60 * 1000);
    }

    /**
     * Dismiss reminder (temporary)
     */
    dismissReminder(reminderKey) {
        // Remove from current queue but don't mark as permanently handled
        this.notificationQueue = this.notificationQueue.filter(item => item.key !== reminderKey);

        // Close SweetAlert modal
        Swal.close();

        // Stop audio
        this.stopAudioAlert();
    }

    /**
     * View medicine schedule
     */
    viewSchedule(medicineId) {
        // Close SweetAlert modal first
        Swal.close();

        // Stop audio
        this.stopAudioAlert();

        // Navigate to schedule page
        window.location.href = `/medicines/${medicineId}/schedule`;
    }

    /**
     * Check if reminder is currently snoozed
     */
    isSnoozed(reminderKey) {
        const snoozeData = this.snoozedReminders.get(reminderKey);
        if (!snoozeData) return false;

        const snoozeUntil = new Date(snoozeData.snoozedUntil);
        return new Date() < snoozeUntil;
    }

    /**
     * Get snooze count for a reminder
     */
    getSnoozeCount(reminderKey) {
        const snoozeData = this.snoozedReminders.get(reminderKey);
        return snoozeData ? snoozeData.count : 0;
    }

    /**
     * Check if reminder is critical (excessive snoozing)
     */
    isCriticalReminder(reminderKey) {
        const snoozeCount = this.getSnoozeCount(reminderKey);
        return snoozeCount >= this.snoozeConfig.criticalThreshold;
    }

    /**
     * Clear snooze data for a reminder
     */
    clearSnoozeData(reminderKey) {
        this.snoozedReminders.delete(reminderKey);
        this.persistData();
    }

    /**
     * Schedule a check for when a snoozed reminder expires
     */
    scheduleSnoozeCheck(reminderKey, delayMs) {
        console.log(`Scheduling snooze check for ${reminderKey} in ${delayMs / 1000} seconds`);
        
        setTimeout(() => {
            console.log(`Snooze timer expired for ${reminderKey}, checking if still valid...`);
            
            // Check if the snooze time has expired
            if (!this.isSnoozed(reminderKey)) {
                console.log(`Snooze expired for ${reminderKey}, triggering immediate check`);
                
                // Get the stored reminder data
                const snoozeData = this.snoozedReminders.get(reminderKey);
                
                if (snoozeData && snoozeData.reminderData) {
                    console.log(`Re-showing snoozed reminder: ${reminderKey}`);
                    // Re-show the notification with stored data
                    this.showNotification(snoozeData.reminderData);
                } else {
                    // Fallback: trigger a backend check to refresh reminders
                    console.log(`No stored data, triggering backend check`);
                    this.checkReminders();
                }
            }
        }, delayMs);
    }

    /**
     * Check if reminder was already handled (marked as taken in database)
     */
    wasReminderHandled(reminder) {
        // This is a simplified check - in a real implementation,
        // you might want to check against a server-side cache
        return false; // For now, assume all pending reminders need notification
    }

    /**
     * Load persisted data from localStorage
     */
    loadPersistedData() {
        try {
            const persistedData = localStorage.getItem('medicineReminderData');
            if (persistedData) {
                const data = JSON.parse(persistedData);

                // Restore shown notifications (but clear old ones after 24 hours)
                if (data.shownNotifications) {
                    const oneDayAgo = new Date(Date.now() - 24 * 60 * 60 * 1000);
                    data.shownNotifications.forEach(notification => {
                        const shownAt = new Date(notification.shownAt);
                        if (shownAt > oneDayAgo) {
                            this.shownNotifications.add(notification.key);
                        }
                    });
                }

                // Restore snooze data and schedule timers
                if (data.snoozedReminders) {
                    Object.entries(data.snoozedReminders).forEach(([key, value]) => {
                        const snoozeUntil = new Date(value.snoozedUntil);
                        const now = new Date();
                        
                        if (now < snoozeUntil) {
                            // Still snoozed, restore it
                            this.snoozedReminders.set(key, value);
                            
                            // Calculate remaining time and schedule the check
                            const remainingMs = snoozeUntil.getTime() - now.getTime();
                            console.log(`Restoring snooze timer for ${key}, ${remainingMs / 1000} seconds remaining`);
                            this.scheduleSnoozeCheck(key, remainingMs);
                        } else {
                            // Snooze expired while page was closed, trigger immediate check
                            console.log(`Snooze for ${key} expired while page was closed, checking now`);
                            if (value.reminderData) {
                                // Re-show immediately
                                setTimeout(() => this.showNotification(value.reminderData), 1000);
                            }
                        }
                    });
                }
            }
        } catch (error) {
            console.error('Error loading persisted reminder data:', error);
        }
    }

    /**
     * Persist data to localStorage
     */
    persistData() {
        try {
            const data = {
                shownNotifications: Array.from(this.shownNotifications).map(key => ({
                    key: key,
                    shownAt: new Date().toISOString()
                })),
                snoozedReminders: Object.fromEntries(this.snoozedReminders),
                lastUpdated: new Date().toISOString()
            };

            localStorage.setItem('medicineReminderData', JSON.stringify(data));
        } catch (error) {
            console.error('Error persisting reminder data:', error);
        }
    }


    /**
     * Show success message
     */
    showSuccessMessage(message) {
        this.showToast(message, 'success');
    }

    /**
     * Show error message
     */
    showErrorMessage(message) {
        this.showToast(message, 'error');
    }

    /**
     * Show toast notification
     */
    showToast(message, type = 'info') {
        // Create toast element
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                <span>${message}</span>
            </div>
        `;

        // Add to page
        document.body.appendChild(toast);

        // Animate in
        setTimeout(() => toast.classList.add('visible'), 10);

        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.classList.remove('visible');
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }, 3000);
    }

    /**
     * Clean up resources
     */
    destroy() {
        this.stopBackgroundCheck();
        this.removeActionCenter();
        this.persistData();
    }
}

// Initialize the reminder system when DOM is ready
let medicineReminderSystem;

function initializeReminderSystem() {
    // Only initialize for authenticated users
    const userId = document.querySelector('meta[name="user-id"]')?.getAttribute('content');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    
    if (userId && csrfToken) {
        console.log('✅ User authenticated (ID:', userId, ')');
        console.log('✅ CSRF token found');
        console.log('✅ Initializing Medicine Reminder System...');
        
        try {
            medicineReminderSystem = new MedicineReminderSystem();
            window.medicineReminderSystem = medicineReminderSystem;
            console.log('✅ Medicine Reminder System initialized successfully');
            console.log('✅ Background check interval:', medicineReminderSystem.checkInterval / 1000, 'seconds');
        } catch (error) {
            console.error('❌ Failed to initialize Medicine Reminder System:', error);
        }
    } else {
        console.log('ℹ️ User not authenticated or CSRF token missing, skipping reminder system');
        console.log('   User ID:', userId || 'not found');
        console.log('   CSRF Token:', csrfToken ? 'found' : 'not found');
    }
}

// Wait for both DOM and SweetAlert2 to be ready
function waitForDependencies() {
    console.log('🔍 Checking dependencies...');
    
    if (typeof Swal === 'undefined') {
        console.log('⏳ Waiting for SweetAlert2...');
        setTimeout(waitForDependencies, 100);
        return;
    }
    
    console.log('✅ SweetAlert2 loaded');
    initializeReminderSystem();
}

// Start initialization when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', waitForDependencies);
} else {
    // DOM already loaded
    waitForDependencies();
}

// Clean up on page unload
window.addEventListener('beforeunload', function() {
    if (medicineReminderSystem) {
        console.log('🧹 Cleaning up reminder system...');
        medicineReminderSystem.destroy();
    }
});

// Handle page visibility changes (e.g., switching tabs)
document.addEventListener('visibilitychange', function() {
    if (medicineReminderSystem && !document.hidden) {
        console.log('👁️ Page visible, checking reminders immediately...');
        medicineReminderSystem.checkReminders();
    }
});

// Export for global access
window.medicineReminderSystem = medicineReminderSystem;
