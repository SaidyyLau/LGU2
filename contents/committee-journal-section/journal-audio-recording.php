<?php

require_once '../../auth.php';
$pageTitle = "Hearing Journal Audio Recording";
require_once '../../includes/header.php';

$host = "localhost:3307";
$dbname = "m10_cjs";
$username = "root";
$password = "root@12345*";
$openaiApiKey = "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";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database $dbname :" . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    header('Content-Type: application/json');

    $file = $_FILES['audio'];
    $title = $_POST['title'] ?? 'Recording_' . time();
    $transcription = $_POST['transcription'] ?? '';

    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(500);
        echo json_encode(['error' => 'File upload failed.']);
        exit;
    }

    $uploadDir = 'recordings/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = $title . '_' . time() . '.webm';
    $filePath = $uploadDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        file_put_contents($filePath . '.txt', $transcription);
        echo json_encode([
            'success' => true,
            'message' => 'File and transcription saved successfully.',
            'path' => $filePath
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save the file.']);
    }
    exit;
}
?>
<style>
    .container {
        display: flex;
        gap: 20px;
        max-width: 1200px;
        margin: auto;
    }

    .left-panel,
    .right-panel {
        background-color: #fff;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .left-panel {
        flex: 2;
    }

    .right-panel {
        flex: 1;
    }

    h2 {
        margin-top: 0;
        color: #007bff;
        border-bottom: 2px solid #eee;
        padding-bottom: 10px;
    }

    .record-info {
        margin-bottom: 20px;
    }

    #record-title {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
        margin-bottom: 10px;
        font-size: 1em;
    }

    .timer {
        text-align: center;
        font-size: 2em;
        font-weight: bold;
        color: #555;
        background-color: #f8f9fa;
        padding: 10px;
        border-radius: 5px;
    }

    .waveform-container {
        height: 100px;
        background-color: #f8f9fa;
        border: 1px solid #ddd;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    canvas#waveform {
        width: 100%;
        height: 100%;
    }

    .controls {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    .controls button {
        padding: 10px 20px;
        font-size: 1em;
        border: none;
        border-radius: 5px;
        color: #fff;
        cursor: pointer;
        transition: background-color 0.2s;
    }

    #startButton {
        background-color: #28a745;
    }

    #startButton:hover {
        background-color: #218838;
    }

    #pauseButton {
        background-color: #ffc107;
    }

    #pauseButton:hover {
        background-color: #e0a800;
    }

    #pauseButton:disabled {
        background-color: #e9ecef;
        cursor: not-allowed;
    }

    #stopButton {
        background-color: #dc3545;
    }

    #stopButton:hover {
        background-color: #c82333;
    }

    #stopButton:disabled {
        background-color: #e9ecef;
        cursor: not-allowed;
    }

    #saveButton {
        background-color: #17a2b8;
    }

    #saveButton:hover {
        background-color: #138496;
    }

    #saveButton:disabled {
        background-color: #e9ecef;
        cursor: not-allowed;
    }

    #recordingsList {
        list-style-type: none;
        padding: 0;
    }

    #recordingsList li {
        background-color: #f8f9fa;
        border: 1px solid #eee;
        border-radius: 5px;
        padding: 15px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: background-color 0.2s;
    }

    #recordingsList li:hover {
        background-color: #e9ecef;
    }

    #recordingsList li .file-title {
        font-weight: bold;
        color: #007bff;
    }

    .file-info {
        font-size: 0.9em;
        color: #6c757d;
    }

    /* CSS ends here */
</style>
</head>

<body>
    <div class="container">
        <div class="left-panel">
            <h2>New Recording</h2>
            <div class="record-info">
                <input type="text" id="record-title" placeholder="Enter title (optional)">
                <div class="timer">00:00:00</div>
            </div>
            <div class="waveform-container">
                <canvas id="waveform"></canvas>
            </div>
            <div class="controls">
                <button id="startButton">Start</button>
                <button id="pauseButton" disabled>Pause</button>
                <button id="stopButton" disabled>Stop</button>
                <button id="saveButton" disabled>Save</button>
            </div>
        </div>
        <div class="right-panel">
            <h2>Recorded Files</h2>
            <ul id="recordingsList">
            </ul>
        </div>
    </div>
    <script>
        // JavaScript starts here
        document.addEventListener('DOMContentLoaded', () => {
            const startButton = document.getElementById('startButton');
            const pauseButton = document.getElementById('pauseButton');
            const stopButton = document.getElementById('stopButton');
            const saveButton = document.getElementById('saveButton');
            const timerDisplay = document.querySelector('.timer');
            const recordingsList = document.getElementById('recordingsList');
            const recordTitleInput = document.getElementById('record-title');
            const waveformCanvas = document.getElementById('waveform');
            const waveformCtx = waveformCanvas.getContext('2d');

            let mediaRecorder;
            let audioChunks = [];
            let isRecording = false;
            let timerInterval;
            let seconds = 0;
            let audioContext;
            let analyser;
            let source;

            // Load recordings from local storage on page load
            loadRecordings();

            startButton.addEventListener('click', startRecording);
            pauseButton.addEventListener('click', pauseRecording);
            stopButton.addEventListener('click', stopRecording);
            saveButton.addEventListener('click', saveRecording);

            function updateTimer() {
                seconds++;
                const h = String(Math.floor(seconds / 3600)).padStart(2, '0');
                const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
                const s = String(seconds % 60).padStart(2, '0');
                timerDisplay.textContent = `${h}:${m}:${s}`;
            }

            async function startRecording() {
                if (isRecording) return;
                isRecording = true;
                startButton.disabled = true;
                pauseButton.disabled = false;
                stopButton.disabled = false;
                saveButton.disabled = true;

                audioChunks = [];
                seconds = 0;
                timerDisplay.textContent = '00:00:00';
                recordTitleInput.value = '';

                timerInterval = setInterval(updateTimer, 1000);

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    mediaRecorder = new MediaRecorder(stream, { mimeType: 'audio/webm; codecs=opus' });
                    mediaRecorder.ondataavailable = event => {
                        if (event.data.size > 0) {
                            audioChunks.push(event.data);
                        }
                    };
                    mediaRecorder.start();

                    // Waveform visualization code
                    audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    analyser = audioContext.createAnalyser();
                    source = audioContext.createMediaStreamSource(stream);
                    source.connect(analyser);
                    analyser.fftSize = 256;
                    const bufferLength = analyser.frequencyBinSize;
                    const dataArray = new Uint8Array(bufferLength);

                    function draw() {
                        if (!isRecording) return;
                        requestAnimationFrame(draw);
                        analyser.getByteFrequencyData(dataArray);

                        waveformCtx.fillStyle = 'rgb(248, 249, 250)';
                        waveformCtx.fillRect(0, 0, waveformCanvas.width, waveformCanvas.height);

                        const barWidth = (waveformCanvas.width / bufferLength) * 2.5;
                        let x = 0;

                        for (let i = 0; i < bufferLength; i++) {
                            const barHeight = dataArray[i] / 2;
                            waveformCtx.fillStyle = `rgb(50, 50, ${barHeight + 100})`;
                            waveformCtx.fillRect(x, waveformCanvas.height - barHeight / 2, barWidth, barHeight / 2);
                            x += barWidth + 1;
                        }
                    }
                    draw();

                } catch (error) {
                    console.error('Error accessing microphone:', error);
                    alert('Could not access microphone. Please ensure permissions are granted.');
                    stopRecording();
                }
            }

            function pauseRecording() {
                if (!isRecording) return;
                isRecording = false;
                mediaRecorder.pause();
                clearInterval(timerInterval);
                pauseButton.textContent = 'Resume';
                startButton.disabled = true;
                pauseButton.removeEventListener('click', pauseRecording);
                pauseButton.addEventListener('click', resumeRecording);
            }

            function resumeRecording() {
                if (isRecording) return;
                isRecording = true;
                mediaRecorder.resume();
                timerInterval = setInterval(updateTimer, 1000);
                pauseButton.textContent = 'Pause';
                pauseButton.removeEventListener('click', resumeRecording);
                pauseButton.addEventListener('click', pauseRecording);
            }

            function stopRecording() {
                if (!isRecording && pauseButton.textContent !== 'Resume') return;
                isRecording = false;
                clearInterval(timerInterval);
                mediaRecorder.stop();
                startButton.disabled = false;
                pauseButton.disabled = true;
                stopButton.disabled = true;
                saveButton.disabled = false;

                if (audioContext) {
                    audioContext.close();
                }
            }

            function saveRecording() {
                const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                const title = recordTitleInput.value.trim() || `Recording_${Date.now()}`;

                const formData = new FormData();
                formData.append('action', 'save');
                formData.append('audio', audioBlob, title + '.webm');
                formData.append('title', title);
                formData.append('transcription', ''); // Empty transcription as it's handled elsewhere

                fetch('index.php', {
                    method: 'POST',
                    body: formData,
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Recording saved to server!');
                            // A more robust solution would reload the list from the server
                            // For this example, we'll keep the local storage method for demonstration
                            displayRecording({
                                id: Date.now(),
                                title,
                                transcription: '',
                                blob: URL.createObjectURL(audioBlob)
                            });
                        } else {
                            console.error('Failed to save recording:', data.error);
                            alert('Failed to save recording.');
                        }
                    })
                    .catch(error => {
                        console.error('Error saving recording:', error);
                        alert('An error occurred while saving.');
                    });
            }

            function loadRecordings() {
                const recordings = JSON.parse(localStorage.getItem('recordings')) || [];
                recordings.forEach(recording => displayRecording(recording));
            }

            function displayRecording(recording) {
                const li = document.createElement('li');
                li.innerHTML = `
                    <div class="file-title">${recording.title}</div>
                    <div class="file-info">${new Date(recording.id).toLocaleString()}</div>
                `;
                li.addEventListener('click', () => {
                    const audio = new Audio();
                    audio.src = recording.blob;
                    audio.play();
                    alert('Playing: ' + recording.title);
                });
                recordingsList.appendChild(li);
            }
        });
        // JavaScript ends here
    </script>
</body>

</html>
<?php require_once '../../includes/footer.php'; ?>