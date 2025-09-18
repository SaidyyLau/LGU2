<?php
// committee_journal_records.php
ob_start();

// Check if this is an API request for search results
$is_api_request = isset($_GET['is_api_request']) && $_GET['is_api_request'] == 'true';

if ($is_api_request) {
    // This is the backend logic for the search
    header('Content-Type: application/json');
    require_once '../../db_connect.php'; // Make sure this path is correct

    // Prepare the base query with LEFT JOINs
    $sql = "SELECT
                m.id,
                m.proposed_title AS title,
                m.record_date AS date,
                m.audio_file,
                h.title AS committee,
                je.speaker AS chair,
                f.feedback_type AS sentiment
            FROM
                m10_records m
            LEFT JOIN
                hearings h ON m.id = h.hearing_id
            LEFT JOIN
                journal_entries je ON h.hearing_id = je.hearing_id
            LEFT JOIN
                feedback f ON h.hearing_id = f.hearing_id
            WHERE 1=1";

    $countSql = "SELECT COUNT(DISTINCT m.id) FROM m10_records m
                 LEFT JOIN hearings h ON m.id = h.hearing_id
                 LEFT JOIN journal_entries je ON h.hearing_id = je.hearing_id
                 LEFT JOIN feedback f ON h.hearing_id = f.hearing_id
                 WHERE 1=1";

    $params = [];
    $types = "";

    // Build the WHERE clause based on filters
    if (!empty($_GET['q'])) {
        $search_term = '%' . $_GET['q'] . '%';
        $sql .= " AND (m.proposed_title LIKE ? OR je.content LIKE ? OR je.speaker LIKE ?)";
        $countSql .= " AND (m.proposed_title LIKE ? OR je.content LIKE ? OR je.speaker LIKE ?)";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "sss";
    }

    if (!empty($_GET['fromDate'])) {
        $sql .= " AND m.record_date >= ?";
        $countSql .= " AND m.record_date >= ?";
        $params[] = $_GET['fromDate'];
        $types .= "s";
    }

    if (!empty($_GET['toDate'])) {
        $sql .= " AND m.record_date <= ?";
        $countSql .= " AND m.record_date <= ?";
        $params[] = $_GET['toDate'];
        $types .= "s";
    }

    if (!empty($_GET['committee'])) {
        $sql .= " AND h.title LIKE ?";
        $countSql .= " AND h.title LIKE ?";
        $committee_term = '%' . $_GET['committee'] . '%';
        $params[] = $committee_term;
        $types .= "s";
    }

    if (!empty($_GET['chair'])) {
        $sql .= " AND je.speaker LIKE ?";
        $countSql .= " AND je.speaker LIKE ?";
        $chair_term = '%' . $_GET['chair'] . '%';
        $params[] = $chair_term;
        $types .= "s";
    }

    if (!empty($_GET['sentiment'])) {
        $sql .= " AND f.feedback_type = ?";
        $countSql .= " AND f.feedback_type = ?";
        $params[] = $_GET['sentiment'];
        $types .= "s";
    }

    if (!empty($_GET['keywords'])) {
        $sql .= " AND je.content LIKE ?";
        $countSql .= " AND je.content LIKE ?";
        $keywords_term = '%' . $_GET['keywords'] . '%';
        $params[] = $keywords_term;
        $types .= "s";
    }

    $sql .= " GROUP BY m.id";

    // Handle pagination
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $pageSize = isset($_GET['pageSize']) ? (int) $_GET['pageSize'] : 6;
    $offset = ($page - 1) * $pageSize;
    $sql .= " LIMIT ? OFFSET ?";
    $params[] = $pageSize;
    $params[] = $offset;
    $types .= "ii";

    // Get total count of records
    $stmtCount = $conn->prepare($countSql);
    if ($types) {
        $countParams = array_slice($params, 0, count($params) - 2);
        $countTypes = substr($types, 0, strlen($types) - 2);
        if (!empty($countParams)) {
            $stmtCount->bind_param($countTypes, ...$countParams);
        }
    }
    $stmtCount->execute();
    $resultCount = $stmtCount->get_result();
    $totalRecords = $resultCount->fetch_array()[0];
    $stmtCount->close();

    // Prepare and execute the main query
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $records = [];
    while ($row = $result->fetch_assoc()) {
        $row['status'] = 'Finalized'; // Hardcoded as per original
        $records[] = $row;
    }

    $stmt->close();
    $conn->close();

    echo json_encode(['records' => $records, 'total' => $totalRecords]);
    exit(); // Stop execution after sending JSON response
}

// If not an API request, show the HTML page
require_once '../../auth.php';
$pageTitle = "Committee Journal Records";
require_once '../../includes/header.php';
?>

<style>
    :root {
        --bg: #f6f8fb;
        --card: #ffffff;
        --muted: #6b7280;
        --accent: #2563eb;
        --accent-2: #06b6d4;
        --glass: rgba(255, 255, 255, 0.7);
        --radius: 12px;
        font-family: 'Inter UI', sans-serif;
    }

    body {
        margin: 0;
        background: linear-gradient(180deg, var(--bg), #eef2ff);
        color: #0f172a;
        font-family: 'Inter UI', sans-serif;
        padding: 28px;
    }

    .search-panel {
        display: flex;
        gap: 12px;
        align-items: center;
        margin: 16px;
    }

    .search-wrap {
        background: var(--card);
        border-radius: 10px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 420px;
        box-shadow: 0 6px 20px rgba(2, 6, 23, 0.06);
        flex: 1;
    }

    .search-input {
        border: 0;
        outline: 0;
        font-size: 14px;
        flex: 1;
    }

    .btn {
        background: var(--accent);
        color: white;
        padding: 8px 12px;
        border-radius: 10px;
        border: 0;
        cursor: pointer;
    }

    .btn.secondary {
        background: transparent;
        color: var(--accent);
        border: 1px solid rgba(37, 99, 235, 0.12);
    }

    .filters-container {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.9), #ffffff);
        border-radius: var(--radius);
        padding: 18px;
        box-shadow: 0 8px 26px rgba(15, 23, 42, 0.06);
        margin-bottom: 16px;
    }

    .filters-container h3 {
        margin-top: 0;
        margin-bottom: 8px;
    }

    .filter-group {
        margin-bottom: 12px;
    }

    label.small {
        display: block;
        font-size: 12px;
        color: var(--muted);
        margin-bottom: 6px;
    }

    input[type=text],
    select,
    input[type=date] {
        width: 100%;
        padding: 8px;
        border-radius: 8px;
        border: 1px solid #e6e9ef;
    }

    .main {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .results-card {
        background: var(--card);
        border-radius: var(--radius);
        padding: 12px;
        box-shadow: 0 6px 20px rgba(2, 6, 23, 0.04);
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th,
    td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #f0f2f6;
        font-size: 14px;
    }

    th {
        font-size: 13px;
        color: var(--muted);
        font-weight: 600;
    }

    tr:hover td {
        background: linear-gradient(90deg, #fff, #fbfdff);
    }

    .actions {
        display: flex;
        gap: 8px;
    }

    .action-btn {
        background: transparent;
        border: 1px solid rgba(15, 23, 42, 0.06);
        padding: 6px 8px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
    }

    .pill-status {
        padding: 6px 10px;
        border-radius: 999px;
        font-weight: 600;
        font-size: 13px;
    }

    .status-finalized {
        background: #e6fffa;
        color: #065f46;
    }

    .status-draft {
        background: #fff7ed;
        color: #92400e;
    }

    mark {
        background: linear-gradient(90deg, #fff4cc, #ffe3b3);
        padding: 0 4px;
        border-radius: 4px;
    }

    .card-view {
        display: none;
    }

    .pagination {
        display: flex;
        gap: 8px;
        align-items: center;
        margin-top: 12px;
    }

    .pg {
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid #eef2f8;
        background: white;
        cursor: pointer;
    }

    .modal {
        position: fixed;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(2, 6, 23, 0.45);
        visibility: hidden;
        opacity: 0;
        transition: all .15s;
    }

    .modal.open {
        visibility: visible;
        opacity: 1;
    }

    .modal-content {
        background: white;
        border-radius: 12px;
        padding: 18px;
        min-width: 360px;
        max-width: 860px;
    }

    @media (max-width:980px) {
        .card-view {
            display: block;
        }

        .table-view {
            display: none;
        }
    }
</style>

<div class="search-panel">
    <div class="search-wrap">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
            
            <path d="M21 21l-4.35-4.35" stroke="#9AA4B2" stroke-width="1.6" stroke-linecap="round" />
            
            <circle cx="11" cy="11" r="6" stroke="#9AA4B2" stroke-width="1.6" />
            
        </svg>
        <input id="searchInput" class="search-input" placeholder="Search journals, committees, keywords..." />
        <div class="filters">
            <div class="chip">Filters ▾</div>
            <button class="btn" id="searchBtn">Search</button>
            </div>
        </div>
</div>

<div class="filters-container" id="sidebar">
    <h3>Advanced Filters</h3>
    <div class="filter-group">
        <label class="small">Date range</label>
        <div style="display:flex;gap:8px">
            <input type="date" id="fromDate" />
            <input type="date" id="toDate" />
            </div>
        </div>
    <div class="filter-group">
        <label class="small">Committee</label>
        <select id="committeeFilter">
            <option value="">All committees</option>
            <option value="finance">Finance</option>
            <option value="education">Education</option>
            <option value="health">Health</option>
            <option value="transport">Transport</option>
            </select>
        </div>
    <div class="filter-group">
        <label class="small">Chairperson</label>
        <input type="text" id="chairFilter" placeholder="Chairperson name" />
        </div>
    <div class="filter-group">
        <label class="small">Feedback Sentiment</label>
        <select id="sentimentFilter">
            <option value="">Any</option>
            <option value="positive">Positive</option>
            <option value="neutral">Neutral</option>
            <option value="negative">Negative</option>
            </select>
        </div>
    <div class="filter-group">
        <label class="small">Keywords / Topics</label>
        <input type="text" id="keywordFilter" placeholder="e.g. budget, vaccination" />
        </div>
    <div style="margin-top:12px;display:flex;gap:8px">
        <button class="btn" id="applyBtn">Apply</button>
        <button class="btn secondary" id="clearBtn">Clear</button>
        </div>
</div>

<main class="main">
    <div class="results-card">
        <div class="table-view">
            <table id="resultsTable">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Date</th>
                        <th>Committee</th>
                        <th>Chairperson</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                        </tr>
                    </thead>
                <tbody id="resultsBody"></tbody>
                </table>
            </div>
        <div class="card-view" id="cardView"></div>
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div class="pagination" id="pagination"></div>
            <div style="color:var(--muted);font-size:13px">Page <span id="pageNum">1</span></div>
            </div>
        </div>
</main>

<div class="modal" id="modal">
    <div class="modal-content" id="modalContent"></div>
</div>

<script>
    let page = 1;
    const pageSize = 6;
    let currentResults = [];
    const resultsBody = document.getElementById('resultsBody');
    const cardView = document.getElementById('cardView');
    const pageNum = document.getElementById('pageNum');
    const pagination = document.getElementById('pagination');

    function escapeHtml(unsafe) {
        return unsafe.replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }

    function highlight(text, term) {
        if (!term) return text;
        const esc = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const re = new RegExp('(' + esc + ')', 'ig');
        return text.replace(re, '<mark>$1</mark>');
    }

    async function fetchDataAndRender() {
        const q = document.getElementById('searchInput').value.trim();
        const committee = document.getElementById('committeeFilter').value;
        const chair = document.getElementById('chairFilter').value.trim();
        const from = document.getElementById('fromDate').value;
        const to = document.getElementById('toDate').value;
        const sentiment = document.getElementById('sentimentFilter').value;
        const kw = document.getElementById('keywordFilter').value.trim();

        const params = new URLSearchParams();
        params.append('is_api_request', 'true');
        if (q) params.append('q', q);
        if (committee) params.append('committee', committee);
        if (chair) params.append('chair', chair);
        if (from) params.append('fromDate', from);
        if (to) params.append('toDate', to);
        if (sentiment) params.append('sentiment', sentiment);
        if (kw) params.append('keywords', kw);
        params.append('page', page);
        params.append('pageSize', pageSize);

        try {
            const response = await fetch(`?${params.toString()}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            currentResults = data.records;
            const totalRecords = data.total;

            render(totalRecords);
        } catch (e) {
            console.error('Error fetching data:', e);
            resultsBody.innerHTML = '<tr><td colspan="7">Failed to load data. Please try again.</td></tr>';
            cardView.innerHTML = '<div style="text-align:center;padding:20px;">Failed to load data.</div>';
        }
    }

    function render(totalRecords) {
        const searchTerm = document.getElementById('searchInput').value.trim().toLowerCase();
        resultsBody.innerHTML = '';
        cardView.innerHTML = '';

        if (currentResults.length === 0) {
            const noResults = `<tr><td colspan="7" style="text-align:center;">No records found.</td></tr>`;
            resultsBody.innerHTML = noResults;
            cardView.innerHTML = '<div style="text-align:center;padding:20px;">No records found.</div>';
        }

        for (const r of currentResults) {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${highlight(escapeHtml(r.title), searchTerm)}</td>
                <td>${r.date}</td>
                <td>${r.committee || 'N/A'}</td>
                <td>${r.chair || 'N/A'}</td>
                <td>${r.location || 'N/A'}</td>
                <td><span class="pill-status ${r.status === 'Finalized' ? 'status-finalized' : 'status-draft'}">${r.status || 'N/A'}</span></td>
                <td class="actions">
                    <button class="action-btn" onclick="view(${r.id})">📄 View</button>
                    <button class="action-btn" onclick="playAudio('${r.audio_file}')">🎙️ Play</button>
                    <button class="action-btn" onclick="openFeedback(${r.id})">💬 Feedback</button>
                    <button class="action-btn" onclick="exportRow(${r.id})">⬇ Export</button>
                </td>`;
            resultsBody.appendChild(tr);

            const card = document.createElement('div');
            card.style.border = '1px solid #eef2f8';
            card.style.borderRadius = '10px';
            card.style.padding = '12px';
            card.style.marginBottom = '10px';
            card.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:flex-start">
                    <div>
                        <div style="font-weight:700">${escapeHtml(r.title)}</div>
                        <div style="color:var(--muted);font-size:13px;margin-top:6px">${r.committee || 'N/A'} • ${r.date} • ${r.location || 'N/A'}</div>
                    </div>
                    <div><div class="pill-status ${r.status === 'Finalized' ? 'status-finalized' : 'status-draft'}">${r.status || 'N/A'}</div></div>
                </div>
                <div style="margin-top:10px;display:flex;gap:8px">
                    <button class="action-btn" onclick="view(${r.id})">View</button>
                    <button class="action-btn" onclick="playAudio('${r.audio_file}')">Play</button>
                    <button class="action-btn" onclick="openFeedback(${r.id})">Feedback</button>
                </div>`;
            cardView.appendChild(card);
        }

        const totalPages = Math.max(1, Math.ceil(totalRecords / pageSize));
        pagination.innerHTML = '';
        if (page > 1) {
            const prev = document.createElement('div');
            prev.className = 'pg';
            prev.textContent = 'Previous';
            prev.onclick = () => {
                page--;
                fetchDataAndRender();
            };
            pagination.appendChild(prev);
        }
        for (let i = 1; i <= totalPages; i++) {
            const p = document.createElement('div');
            p.className = 'pg';
            p.textContent = i;
            if (i === page) p.style.fontWeight = '700';
            p.onclick = (() => {
                const v = i;
                return () => {
                    page = v;
                    fetchDataAndRender();
                };
            })();
            pagination.appendChild(p);
        }
        if (page < totalPages) {
            const next = document.createElement('div');
            next.className = 'pg';
            next.textContent = 'Next';
            next.onclick = () => {
                page++;
                fetchDataAndRender();
            };
            pagination.appendChild(next);
        }
        pageNum.textContent = page;
    }

    document.getElementById('searchBtn').addEventListener('click', fetchDataAndRender);
    document.getElementById('applyBtn').addEventListener('click', () => {
        page = 1;
        fetchDataAndRender();
    });
    document.getElementById('clearBtn').addEventListener('click', () => {
        document.getElementById('searchInput').value = '';
        document.getElementById('committeeFilter').value = '';
        document.getElementById('chairFilter').value = '';
        document.getElementById('fromDate').value = '';
        document.getElementById('toDate').value = '';
        document.getElementById('sentimentFilter').value = '';
        document.getElementById('keywordFilter').value = '';
        page = 1;
        fetchDataAndRender();
    });

    function openModal(html) {
        document.getElementById('modalContent').innerHTML = html + '<div style="text-align:right;margin-top:12px"><button class="btn" onclick="closeModal()">Close</button></div>';
        document.getElementById('modal').classList.add('open');
    }
    function closeModal() {
        document.getElementById('modal').classList.remove('open');
    }
    document.getElementById('modal').addEventListener('click', e => {
        if (e.target === document.getElementById('modal')) closeModal();
    });

    function view(id) {
        openModal(`<h3>Viewing record ID: ${id}</h3><p>Loading full content from backend...</p>`);
    }

    function playAudio(audioFile) {
        if (!audioFile || audioFile === 'null') {
            openModal(`<h3>No Audio File</h3><p>This record does not have an associated audio file.</p>`);
            return;
        }
        openModal(`<h3>Playing audio</h3><audio controls><source src="${audioFile}" type="audio/mp3"></audio>`);
    }

    function openFeedback(id) {
        openModal(`<h3>Feedback for record ID: ${id}</h3><p>Loading feedback and notes...</p>`);
    }

    function exportRow(id) {
        openModal(`<h3>Exporting record ID: ${id}</h3><p>Generating CSV...</p>`);
    }

    fetchDataAndRender();
</script>

<?php require_once '../../includes/footer.php'; ?>