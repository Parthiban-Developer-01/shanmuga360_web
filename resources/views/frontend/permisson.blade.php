<button id="notify-btn">Enable Notifications</button>

<script>
document.getElementById('notify-btn').addEventListener('click', function () {
    if ('Notification' in window) {
        Notification.requestPermission().then(function (permission) {
            if (permission === 'granted') {
                console.log('Notification permission granted.');
                // Now you can send notifications
            } else if (permission === 'denied') {
                console.log('Notification permission denied.');
            }
        });
    }
});
</script>