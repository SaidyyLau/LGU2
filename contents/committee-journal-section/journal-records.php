<?php
// committee_journal_records.php
ob_start();

require_once '../../auth.php';
$pageTitle = "Committee Journal Records";
require_once '../../includes/header.php';
?>
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        background: #f4f6f9;
        color: #333;
    }

    header {
        background: #2c3e50;
        color: #fff;
        padding: 15px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    header h1 {
        margin: 0;
        font-size: 22px;
    }

    .btn-group button {
        background: #3498db;
        border: none;
        padding: 10px 15px;
        margin-left: 8px;
        border-radius: 6px;
        cursor: pointer;
        color: white;
        font-size: 14px;
    }

    .btn-group button:hover {
        background: #2980b9;
    }

    .container {
        display: flex;
        padding: 20px;
    }

    .main {
        flex: 3;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }

    .sidebar {
        flex: 1;
        margin-left: 20px;
    }

    .search-bar input {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #ccc;
        margin-bottom: 15px;
    }

    .filters {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        padding: 15px;
    }

    .filters h3 {
        margin-bottom: 10px;
        font-size: 16px;
    }

    .filters button {
        display: block;
        width: 100%;
        background: #ecf0f1;
        border: none;
        padding: 10px;
        margin: 5px 0;
        border-radius: 6px;
        cursor: pointer;
        text-align: left;
    }

    .filters button:hover {
        background: #bdc3c7;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    th,
    td {
        padding: 12px;
        border-bottom: 1px solid #ddd;
        text-align: left;
        font-size: 14px;
    }

    th {
        background: #f8f9fa;
    }

    .status-draft {
        color: #e67e22;
        font-weight: bold;
    }

    .status-final {
        color: #27ae60;
        font-weight: bold;
    }

    .actions button {
        padding: 6px 10px;
        margin: 0 2px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 12px;
        color: white;
    }

    .view {
        background: #3498db;
    }

    .edit {
        background: #f39c12;
    }

    .delete {
        background: #e74c3c;
    }

    .export {
        background: #2ecc71;
    }

    footer {
        margin-top: 20px;
        text-align: right;
        font-size: 13px;
        color: #555;
    }
</style>
</head>

<div class="btn-group">
    <button>Add New Journal</button>
    <button>Export All</button>
    <button>Archive Selected</button>
</div>
<div class="container">
    <!-- Main Section -->
    <div class="main">
        <table>
            <thead>
                <tr>
                    <th>Journal ID / Title</th>
                    <th>Date</th>
                    <th>Committee</th>
                    <th>Chairperson</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Total Feedback</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>#101 - Budget Hearing</td>
                    <td>2025-08-15</td>
                    <td>Finance</td>
                    <td>Maria Santos</td>
                    <td>Hall A</td>
                    <td class="status-final">Final</td>
                    <td>12</td>
                    <td class="actions">
                        <button class="view">View</button>
                        <button class="edit">Edit</button>
                        <button class="delete">Delete</button>
                        <button class="export">Export</button>
                    </td>
                </tr>
                <tr>
                    <td>#102 - Education Policy</td>
                    <td>2025-08-20</td>
                    <td>Education</td>
                    <td>Juan Dela Cruz</td>
                    <td>Room B</td>
                    <td class="status-draft">Draft</td>
                    <td>5</td>
                    <td class="actions">
                        <button class="view">View</button>
                        <button class="edit">Edit</button>
                        <button class="delete">Delete</button>
                        <button class="export">Export</button>
                    </td>
                </tr>
            </tbody>
        </table>
        <footer>
            Showing 1–10 of 250 records
        </footer>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="search-bar">
            <input type="text" placeholder="🔍 Search records...">
        </div>
        <div class="filters">
            <h3>Quick Filters</h3>
            <button>Drafts</button>
            <button>Finals</button>
            <button>Archived</button>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>