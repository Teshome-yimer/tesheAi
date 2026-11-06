<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>ክፍያዎን በማረጋገጥ ላይ...</title>
    <style>
        body { background-color: #0f172a; color: white; text-align: center; font-family: sans-serif; padding-top: 100px; }
        .spinner { border: 4px solid rgba(255, 255, 255, 0.1); width: 50px; height: 50px; border-radius: 50%; border-left-color: #38bdf8; animation: spin 1s linear infinite; margin: 20px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <h2>⏳ ክፍያዎ እየተረጋገጠ ነው፣ እባክዎ ትንሽ ይጠብቁ...</h2>
    <p>ክፍያዎ እንደተረጋገጠ በራሱ ወደ ዳሽቦርድ ይመራዎታል።</p>
    <div class="spinner" id="spinner"></div>
    <div id="status-msg"></div>

    <script>
        const orderId = "{{ $order->id }}";
        let attempts = 0;
        const maxAttempts = 15; // የ 30 ሰከንድ ገደብ

        const checkStatus = setInterval(async () => {
            attempts++;
            try {
                let res = await fetch(`/api/order/${orderId}/status`);
                let data = await res.json();

                if (data.status === 'paid' || data.status === 'completed') {
                    clearInterval(checkStatus);
                    window.location.href = "{{ route('student.dashboard') }}";
                }
            } catch (err) {
                console.error(err);
            }

            if (attempts >= maxAttempts) {
                clearInterval(checkStatus);
                document.getElementById('spinner').style.display = 'none';
                document.getElementById('status-msg').innerHTML = `
                    <p style="color: #f87171;">ማረጋገጡ ትንሽ ጊዜ እየወሰደ ነው፡</p>
                    <a href="{{ route('student.dashboard') }}" style="color: #38bdf8;">ቀጥታ ወደ ዳሽቦርድ ይሂዱ</a>
                `;
            }
        }, 2000);
    </script>
</body>
</html>
