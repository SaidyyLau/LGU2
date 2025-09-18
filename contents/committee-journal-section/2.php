<?php

ob_start();

require_once '../../auth.php';
$pageTitle = "Audio Recording & Transcription";
require_once '../../includes/header.php';
?>
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body {
        background-color: #edf2f7;
    }

    .container-box {
        max-width: 1000px;
        margin: 30px auto;
        padding: 20px 30px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
    }

    .top-buttons .btn {
        font-weight: 600;
    }

    .section {
        display: none;
    }

    .section.active {
        display: block;
    }

    .transcript {
        border: 1px solid #cbd5e0;
        border-radius: 8px;
        padding: 15px;
        background-color: #f7fafc;
        max-height: 400px;
        overflow-y: auto;
    }

    .transcript p {
        padding: 8px;
        margin: 0 0 5px;
        line-height: 1.5;
    }

    .transcript p:focus {
        outline: 2px dashed #2b6cb0;
    }
</style>

<div class="container-box">
    <!-- Buttons -->
    <div class="top-buttons mb-3">
        <button id="journalBtn" class="btn btn-primary me-2 active">Journal</button>
        <button id="feedbackBtn" class="btn btn-secondary">Feedback</button>
    </div>

    <!-- Journal Section -->
    <div id="journalSection" class="section active">
        <h2 class="h5 mb-3">Transcript Editor</h2>
        <div class="transcript" contenteditable="true" id="transcriptBox">
            <p>Click here to edit or paste the transcript from audio.</p>
        </div>
        <button class="btn btn-success mt-3">Save Transcript</button>
    </div>

    <!-- Feedback Section -->
    <div id="feedbackSection" class="section">
        <h2 class="h5 mb-3">Citizen Feedback Input</h2>
        <form id="feedbackForm" class="row g-3">
            <div class="col-md-6">
                <label for="citizenName" class="form-label">Citizen Name</label>
                <input type="text" id="citizenName" class="form-control" placeholder="Enter citizen name">
            </div>
            <div class="col-md-6">
                <label for="agendaItem" class="form-label">Agenda Item</label>
                <select id="agendaItem" class="form-select">
                    <option value="">Select agenda item</option>
                    <option value="Community Park Project">Community Park Project</option>
                    <option value="Transportation Plan">Transportation Plan</option>
                    <option value="Sanitation Inspection">Sanitation Inspection</option>
                </select>
            </div>
            <div class="col-12">
                <label for="feedbackText" class="form-label">Feedback</label>
                <textarea id="feedbackText" class="form-control" rows="6" placeholder="Enter feedback"></textarea>
            </div>
            <div class="col-md-6">
                <label for="feedbackType" class="form-label">Feedback Type</label>
                <select id="feedbackType" class="form-select">
                    <option value="">Select type</option>
                    <option value="Support">Support</option>
                    <option value="Neutral">Neutral</option>
                    <option value="Oppose">Oppose</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-success" type="submit">Save Feedback</button>
            </div>
        </form>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Toggle Sections
    const journalBtn = document.getElementById('journalBtn');
    const feedbackBtn = document.getElementById('feedbackBtn');
    const journalSection = document.getElementById('journalSection');
    const feedbackSection = document.getElementById('feedbackSection');

    journalBtn.addEventListener('click', () => {
        journalSection.classList.add('active');
        feedbackSection.classList.remove('active');
        journalBtn.classList.add('btn-primary');
        journalBtn.classList.remove('btn-secondary');
        feedbackBtn.classList.remove('btn-primary');
        feedbackBtn.classList.add('btn-secondary');
    });

    feedbackBtn.addEventListener('click', () => {
        feedbackSection.classList.add('active');
        journalSection.classList.remove('active');
        feedbackBtn.classList.add('btn-primary');
        feedbackBtn.classList.remove('btn-secondary');
        journalBtn.classList.remove('btn-primary');
        journalBtn.classList.add('btn-secondary');
    });

    // Append feedback to transcript
    const feedbackForm = document.getElementById('feedbackForm');
    const transcript = document.getElementById('transcriptBox');

    feedbackForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const citizenName = document.getElementById('citizenName').value.trim();
        const agendaItem = document.getElementById('agendaItem').value;
        const feedbackText = document.getElementById('feedbackText').value.trim();
        const feedbackType = document.getElementById('feedbackType').value;

        if (feedbackText === "" || citizenName === "" || agendaItem === "" || feedbackType === "") {
            alert("Please fill all fields before saving feedback.");
            return;
        }

        const newParagraph = document.createElement('p');
        newParagraph.textContent = `Citizen Feedback (${feedbackType}): [${citizenName}] on "${agendaItem}" - ${feedbackText}`;
        transcript.appendChild(newParagraph);

        // Clear form values
        feedbackForm.reset();

        // Switch to journal tab automatically
        journalBtn.click();
    });
</script>
<?php require_once '../../includes/footer.php'; ?>