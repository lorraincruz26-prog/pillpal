// reminder.js

const gracePeriod = 60 * 1000; // 1 minute grace period after scheduled time

// Load previously triggered alarms from localStorage
let activeAlarms = JSON.parse(localStorage.getItem("activeAlarms") || "{}");

// 🛑 Stop alarm function
function stopAlarm(key) {
  const alarm = document.getElementById("alarmSound");
  if (alarm) {
    alarm.pause();
    alarm.currentTime = 0;
    alarm.loop = false;
  }

  if (key) {
    activeAlarms[key] = true;
    localStorage.setItem("activeAlarms", JSON.stringify(activeAlarms));
  }

  Swal.close();
}

// ✅ Show reminder popup
function showReminder(medName, time) {
  const alarm = document.getElementById("alarmSound");
  const key = medName + "_" + time;

  if (activeAlarms[key]) return; // already triggered

  activeAlarms[key] = true; // mark as triggered in session

  if (alarm) {
    alarm.loop = true;
    alarm.play();

    // Some browsers stop audio after a while, so repeat every 3 seconds
    const alarmInterval = setInterval(() => {
      if (alarm.paused) alarm.play();
    }, 3000);

    // Stop the repeating interval when user clicks OK
    Swal.fire({
      title: '💊 Time to take medicine!',
      html: `<strong>${medName}</strong> - Scheduled at ${time}`,
      icon: 'info',
      confirmButtonText: 'OK',
      allowOutsideClick: false,
      allowEscapeKey: false,
    }).then(() => {
      clearInterval(alarmInterval); // stop forcing audio
      stopAlarm(key);
    });
  }
}

// ⏰ Format time as HH:MM
function formatTime(date) {
  const h = String(date.getHours()).padStart(2, "0");
  const m = String(date.getMinutes()).padStart(2, "0");
  return `${h}:${m}`;
}

// 🔄 Check every second for reminders
function checkReminders() {
  const now = new Date();

  document.querySelectorAll("#hiddenSchedule tr").forEach((row) => {
    const medName = row.children[0].innerText;
    const time = row.children[1].innerText;
    const key = medName + "_" + time;

    if (!activeAlarms[key]) {
      const [h, m] = time.split(':');
      const scheduled = new Date();
      scheduled.setHours(parseInt(h));
      scheduled.setMinutes(parseInt(m));
      scheduled.setSeconds(0);

      // Show popup if current time >= scheduled time
      if (now.getTime() >= scheduled.getTime()) {
        showReminder(medName, time);
      }
    }
  });
}

// Start checking every second
setInterval(checkReminders, 1000);
