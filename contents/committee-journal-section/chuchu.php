<?php
// index.php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Public Hearing Recording & Live Transcription</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <script src="https://code.iconify.design/3/3.1.0/iconify.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f4f6f9;
            color: #333;
        }

        .card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            max-width: 800px;
            margin: auto;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h2,
        h3 {
            margin-top: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #1d4ed8;
        }

        .controls {
            margin-top: 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        button {
            padding: 10px 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            color: white;
            background: #1d4ed8;
            transition: background 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        button:hover:enabled {
            background: #2563eb;
        }

        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        button.secondary {
            background: #374151;
        }

        #transcript {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px;
            height: 250px;
            overflow-y: auto;
            background: #fafafa;
            white-space: pre-wrap;
            margin-top: 10px;
        }

        #status {
            margin-top: 10px;
            font-size: 14px;
            color: #555;
        }

        #timer {
            font-weight: bold;
            color: #dc2626;
        }
    </style>
</head>

<body>
    <div class="card">
        <h2>
            <span class="iconify" data-icon="mdi:account-voice"></span>
            Public Hearing Recording
        </h2>
        <div class="controls">
            <button id="startBtn">
                <span class="iconify" data-icon="mdi:record-circle"></span> Start Recording
            </button>
            <button id="stopBtn" disabled>
                <span class="iconify" data-icon="mdi:stop-circle-outline"></span> Stop Recording
            </button>
            <button id="downloadAudioBtn" class="secondary" disabled>
                <span class="iconify" data-icon="mdi:music"></span> Download Audio
            </button>
            <button id="downloadTranscriptBtn" class="secondary" disabled>
                <span class="iconify" data-icon="mdi:file-document"></span> Download Transcript
            </button>
        </div>
        <div id="status">
            <span class="iconify" data-icon="mdi:information-outline"></span>
            Status: Idle | Time: <span id="timer">00:00</span>
        </div>

        <h3>
            <span class="iconify" data-icon="mdi:note-text"></span> Live Transcript
        </h3>
        <div id="transcript">Transcript will appear here...</div>
    </div>

    <script>
        let mediaRecorder, ws;
        let audioChunks = [];
        let transcriptText = "";
        let startTime, timerInterval;

        const startBtn = document.getElementById("startBtn");
        const stopBtn = document.getElementById("stopBtn");
        const downloadAudioBtn = document.getElementById("downloadAudioBtn");
        const downloadTranscriptBtn = document.getElementById("downloadTranscriptBtn");
        const transcriptDiv = document.getElementById("transcript");
        const statusEl = document.getElementById("status");
        const timerEl = document.getElementById("timer");

        function updateTimer() {
            const elapsed = Math.floor((Date.now() - startTime) / 1000);
            const minutes = String(Math.floor(elapsed / 60)).padStart(2, "0");
            const seconds = String(elapsed % 60).padStart(2, "0");
            timerEl.textContent = `${minutes}:${seconds}`;
        }

        startBtn.onclick = async () => {
            let stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(stream, { mimeType: "audio/webm" });
            audioChunks = [];
            transcriptText = "";
            transcriptDiv.innerText = "Listening...";

            ws = new WebSocket("ws://localhost:3000");
            ws.onmessage = (event) => {
                let data = JSON.parse(event.data);
                transcriptText += data.transcript + "\n";
                transcriptDiv.innerText = transcriptText;
                transcriptDiv.scrollTop = transcriptDiv.scrollHeight;
            };

            mediaRecorder.ondataavailable = (e) => {
                if (e.data.size > 0) {
                    audioChunks.push(e.data);
                    if (ws.readyState === 1) {
                        ws.send(e.data);
                    }
                }
            };

            mediaRecorder.start(250);
            startBtn.disabled = true;
            stopBtn.disabled = false;
            downloadAudioBtn.disabled = true;
            downloadTranscriptBtn.disabled = true;
            statusEl.innerHTML = `<span class="iconify" data-icon="mdi:record"></span> Status: Recording...`;
            startTime = Date.now();
            timerInterval = setInterval(updateTimer, 1000);
        };

        stopBtn.onclick = () => {
            mediaRecorder.stop();
            ws.close();
            stopBtn.disabled = true;
            startBtn.disabled = false;
            clearInterval(timerInterval);
            statusEl.innerHTML = `<span class="iconify" data-icon="mdi:stop"></span> Status: Recording stopped`;

            // Enable downloads
            downloadAudioBtn.disabled = false;
            downloadTranscriptBtn.disabled = false;
        };

        downloadAudioBtn.onclick = () => {
            const blob = new Blob(audioChunks, { type: "audio/webm" });
            const url = URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = url;
            a.download = "hearing_recording.webm";
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        };

        downloadTranscriptBtn.onclick = () => {
            const blob = new Blob([transcriptText], { type: "text/plain" });
            const url = URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = url;
            a.download = "hearing_transcript.txt";
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        };
    </script>
</body>

</html>