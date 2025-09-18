<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hearing Feedback</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            background-color: #f4f7f9;
            color: #333;
            margin: 0;
            padding: 20px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        #status-label {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            color: #fff;
            background-color: #ff9800;
            /* Default: Pending */
        }

        main {
            display: flex;
            gap: 20px;
        }

        #transcript-section,
        #feedback-section {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            flex: 1;
        }

        h1,
        h2 {
            color: #2c3e50;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 10px;
            margin-top: 0;
        }

        #transcript-viewer {
            white-space: pre-wrap;
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
            max-height: 400px;
            overflow-y: auto;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }

        textarea,
        select {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-family: inherit;
            font-size: 14px;
        }

        button {
            background-color: #3498db;
            color: #fff;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #2980b9;
        }

        #feedback-list-container {
            margin-top: 30px;
        }

        #feedback-list {
            list-style-type: none;
            padding: 0;
        }

        .feedback-entry {
            background-color: #ecf0f1;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .feedback-entry p {
            margin: 0;
        }

        .feedback-entry .category-tag {
            background-color: #34495e;
            color: #fff;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            white-space: nowrap;
            margin-left: 10px;
        }
    </style>
</head>

<body>
    <header>
        <h1>Hearing Feedback</h1>
        <div id="status-label">Status: Pending Feedback</div>
    </header>

    <main>
        <section id="transcript-section">
            <h2>Transcript</h2>
            <div id="transcript-viewer">
                <p><strong>[Opening Remarks]</strong> The chairman opened the session by outlining the agenda for the
                    day, focusing on the proposed infrastructure bill. He emphasized the importance of public-private
                    partnerships in funding these projects.</p>
                <p><strong>[Witness Testimony]</strong> Mr. John Doe, a policy expert, provided his testimony. He
                    highlighted the potential economic benefits of the bill but also raised concerns about its long-term
                    financial sustainability.</p>
                <p><strong>[Q&A Session]</strong> During the question and answer period, Senator Jane Smith inquired
                    about the bill's impact on local communities. Mr. Doe responded by detailing a few pilot programs
                    that have shown promising results in similar contexts.</p>
            </div>
        </section>

        <section id="feedback-section">
            <h2>Add Your Feedback</h2>
            <form id="feedback-form">
                <div class="form-group">
                    <label for="feedback-text">Observations / Remarks:</label>
                    <textarea id="feedback-text" rows="6" placeholder="Enter your notes here..."></textarea>
                </div>
                <div class="form-group">
                    <label for="feedback-category">Category:</label>
                    <select id="feedback-category">
                        <option value="Finance">Finance 💰</option>
                        <option value="Policy">Policy 📜</option>
                        <option value="Infrastructure">Infrastructure 🏗️</option>
                        <option value="Legal">Legal ⚖️</option>
                        <option value="Requires Follow-up">Requires Follow-up 📝</option>
                        <option value="Important">Important 📌</option>
                    </select>
                </div>
                <button type="submit">Submit Feedback</button>
            </form>

            <div id="feedback-list-container">
                <h2>Submitted Feedback</h2>
                <ul id="feedback-list">
                </ul>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const feedbackForm = document.getElementById('feedback-form');
            const feedbackList = document.getElementById('feedback-list');
            const statusLabel = document.getElementById('status-label');
            const feedbackTextarea = document.getElementById('feedback-text');
            const feedbackCategory = document.getElementById('feedback-category');

            let feedbackCount = 0;

            feedbackForm.addEventListener('submit', (event) => {
                event.preventDefault(); // Prevent the form from submitting normally

                const feedbackText = feedbackTextarea.value.trim();
                const category = feedbackCategory.value;

                if (feedbackText === '') {
                    alert('Please enter your feedback before submitting.');
                    return;
                }

                // Create a new list item for the feedback entry
                const newFeedbackEntry = document.createElement('li');
                newFeedbackEntry.classList.add('feedback-entry');

                const feedbackContent = document.createElement('p');
                feedbackContent.textContent = feedbackText;

                const categoryTag = document.createElement('span');
                categoryTag.classList.add('category-tag');
                categoryTag.textContent = category;

                newFeedbackEntry.appendChild(feedbackContent);
                newFeedbackEntry.appendChild(categoryTag);

                feedbackList.appendChild(newFeedbackEntry);

                // Clear the form fields after submission
                feedbackTextarea.value = '';
                feedbackCategory.value = 'Finance'; // Reset to default

                // Update the status label
                feedbackCount++;
                statusLabel.textContent = 'Status: Feedback Added';
                statusLabel.style.backgroundColor = '#27ae60'; // Green color for added status

                // In a real application, you would send this data to a backend microservice here
                // For example:
                // const feedbackData = { text: feedbackText, category: category };
                // fetch('/api/feedback', {
                //     method: 'POST',
                //     headers: { 'Content-Type': 'application/json' },
                //     body: JSON.stringify(feedbackData)
                // }).then(response => response.json())
                //   .then(data => console.log('Success:', data))
                //   .catch(error => console.error('Error:', error));
            });
        });
    </script>
</body>

</html>