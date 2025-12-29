<?php
require '../conn.php';
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Leader-ML'])) {
    echo "<script>alert('Not Authorized');window.location.href = 'index.php';</script>";
    exit;
}

// Logout
if (isset($_POST['btn_logout'])) {
    session_destroy();
    header('location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Production Plan</title>
    <script src="../js/color-modes.js"></script>
    <script src="../js/jquery-3.7.1.js"></script>
    <script src="../js/jquery-ui.js"></script>
    <link rel="stylesheet" href="../css/jquery-ui.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/dashboard.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css" rel="stylesheet">
    <style>
        th,
        td {
            font-size: 12px;
            text-align: center;
            vertical-align: middle;
            min-width: 100px;
        }

        table {
            width: 100%;
        }

        select,
        button {
            margin: 5px;
        }

        .sticky-col {
            position: sticky;
            left: 0;
            background-color: #212529;
            z-index: 2;
        }

        .sticky-header {
            z-index: 3;
        }
    </style>
</head>

<body>
    <!-- Themes Mode -->
    <?php include '../library/themes.php'; ?>
    <div class="container-fluid mt-3">
        <!-- ROW 1 -->
        <div class="row mb-3">
            <!-- Button Main Menu -->
            <div class="col text-start">
                <a href="../dashboard.php" class="btn btn-sm btn-outline-success mx-1" style="width: 150px;">Main Menu</a>
            </div>
            <!-- Button Sub Menu -->
            <div class="col text-center">
                <a href="index.php" class="btn btn-sm btn-outline-primary mx-1" style="width: 150px;">Dashboard</a>
                <a href="history.php" class="btn btn-sm btn-outline-info mx-1" style="width: 150px;">Production Report</a>
                <a href="inputPlanning.php" class="btn btn-sm btn-outline-warning mx-1" style="width: 150px;">Input Planning</a>
            </div>
            <!-- Button Logout -->
            <div class="col text-end">
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</button>
            </div>
            <!-- Modal Logout -->
            <div class="text-start modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="" method="POST">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="logoutModalLabel">Notification</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                Logout?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
                                <button type="submit" class="btn btn-primary" name="btn_logout">Yes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- ROW 2 -->
        <div>
            <h3 class="text-center mb-4">Main Line - Production Plan</h3>
            <div class="d-flex justify-content-center align-items-center mb-3">
                <button class="btn btn-sm btn-primary me-3" style="width: 150px;" onclick="generateTable()">Refresh</button>
                <button class="btn btn-sm btn-success me-3" style="width: 150px;" onclick="submitPlanning()">Save</button>
            </div>
            <div id="updateStatus" class="mt-2"></div>
            <div id="tablePlanning" class="table-responsive"></div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            generateTable();
        });

        function generateTable() {
            const today = new Date();
            const modelTypes = [
                "All-Indoor", "AU-A5BEY2", "AU-A5BBY2", "AU-A5BMY2", "AU-A7BEY", "AU-AP7BMY",
                "AU-A9BEY2", "AU-A9BBY2", "AU-A9BMY2", "AU-A9CAY", "AU-X6BEY", "AU-X6BMY",
                "AU-X8BEY", "AU-X8BMY", "AU-X10BEY", "AU-X10BMY", "AU-X13BEY", "AU-X13BMY"
            ];
            const shifts = [1, 2, 3];
            const daysOfWeek = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];

            const dates = [];
            for (let i = 0; i <= 2; i++) {
                const date = new Date(today);
                date.setDate(today.getDate() + i);
                dates.push(date);
            }

            const startDate = dates[0].toISOString().split("T")[0];
            const endDate = dates[dates.length - 1].toISOString().split("T")[0];

            // Fetch existing data first
            fetch('getPlanning.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        startDate,
                        endDate
                    })
                })
                .then(response => response.json())
                .then(existingData => {
                    let table = `<table class="table table-bordered"><thead><tr><th class="sticky-col sticky-header" rowspan="2">Model</th>`;

                    for (let d of dates) {
                        const dayName = daysOfWeek[d.getDay()];
                        const dateLabel = `${d.getDate()}-${d.getMonth() + 1}-${d.getFullYear()}`;
                        table += `<th colspan="3">${dayName}, ${dateLabel}</th>`;
                    }

                    table += `</tr><tr>`;
                    for (let i = 0; i < dates.length; i++) {
                        table += shifts.map(s => `<th>Shift ${s}</th>`).join('');
                    }
                    table += `</tr></thead><tbody>`;

                    for (let type of modelTypes) {
                        table += `<tr><td class="sticky-col">${type}</td>`;
                        for (let d of dates) {
                            const day = d.getDate();
                            for (let s of shifts) {
                                const name = `${type}_${day}_${s}`;
                                const value = existingData[name] || 0;
                                table += `<td><input type="number" class="form-control form-control-sm" name="${name}" value="${value}"></td>`;
                            }
                        }
                        table += `</tr>`;
                    }

                    table += `</tbody></table>`;
                    document.getElementById("tablePlanning").innerHTML = table;
                });
        }

        function submitPlanning() {
            const inputs = document.querySelectorAll("input[type='number']");
            const data = {};

            inputs.forEach(input => {
                data[input.name] = parseInt(input.value) || 0;
            });

            fetch('updatePlanning.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert("Data berhasil disimpan!");
                    } else {
                        alert("Gagal menyimpan data.");
                        console.error(result.error);
                    }
                })
                .catch(error => {
                    alert("Terjadi kesalahan saat mengirim data.");
                    console.error(error);
                });
        }
    </script>
    <script src="../js/bootstrap.bundle.min.js"></script>
</body>

</html>