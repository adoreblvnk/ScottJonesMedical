<?php
// /views/pdf/medical-report.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Medical Dossier - <?= htmlspecialchars($user['full_name']) ?></title>
    <style>
        /* Neo-Swiss Brutalist PDF Styling */
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            color: #121212;
            background-color: #F4F4F0;
        }

        h1, h2, h3, h4 {
            margin: 0;
            padding: 0;
            font-weight: bold;
            text-transform: uppercase;
        }

        /* Header Section */
        .header {
            border-bottom: 4px solid #121212;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 32px;
            letter-spacing: -1px;
            color: #E63946; /* Safety Vermilion */
        }

        .header p {
            font-size: 14px;
            margin: 5px 0 0;
            color: #121212;
            font-weight: bold;
        }

        /* Brutalist Block */
        .brutal-block {
            border: 2px solid #121212;
            background-color: #FFFFFF;
            margin-bottom: 30px;
            /* Box-shadow simulation using border-bottom/right not perfectly supported in dompdf, but we'll stick to a clean solid box */
        }

        .brutal-block-header {
            background-color: #121212;
            color: #FFFFFF;
            padding: 10px 15px;
        }

        .brutal-block-header h2 {
            font-size: 16px;
            letter-spacing: 1px;
        }

        .brutal-block-content {
            padding: 15px;
        }

        /* Profile Data Grid (Table for dompdf compatibility) */
        table.profile-grid {
            width: 100%;
            border-collapse: collapse;
        }

        table.profile-grid td {
            padding: 10px 0;
            vertical-align: top;
            font-size: 14px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        table.profile-grid tr:last-child td {
            border-bottom: none;
        }

        table.profile-grid td.label {
            font-weight: bold;
            width: 30%;
            text-transform: uppercase;
            font-size: 12px;
            color: #555;
        }

        /* Appointments Table */
        table.appointments {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        table.appointments th, table.appointments td {
            border: 1px solid #121212;
            padding: 8px;
            text-align: left;
        }

        table.appointments th {
            background-color: #F4F4F0;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border: 1px solid #121212;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-completed { background-color: #e0e0e0; }
        .status-booked { background-color: #E63946; color: white; }
        .status-cancelled { background-color: #ffcccc; color: #121212; }
        .status-rescheduled { background-color: #ffffcc; color: #121212; }

        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 10px;
            color: #555;
            border-top: 2px solid #121212;
            padding-top: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Scott Jones Medical</h1>
        <p>OFFICIAL MEDICAL DOSSIER</p>
        <p style="font-weight: normal; font-size: 12px;">Generated on: <?= date('Y-m-d H:i:s') ?></p>
    </div>

    <!-- Patient Details -->
    <div class="brutal-block">
        <div class="brutal-block-header">
            <h2>Patient Information</h2>
        </div>
        <div class="brutal-block-content">
            <table class="profile-grid">
                <tr>
                    <td class="label">Full Name</td>
                    <td><?= htmlspecialchars($user['full_name']) ?></td>
                </tr>
                <tr>
                    <td class="label">Email Address</td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Medical Profile -->
    <div class="brutal-block">
        <div class="brutal-block-header">
            <h2>Medical Profile</h2>
        </div>
        <div class="brutal-block-content">
            <table class="profile-grid">
                <tr>
                    <td class="label">Blood Type</td>
                    <td>
                        <span style="font-size: 18px; font-weight: bold;">
                            <?= htmlspecialchars($medicalRecord['blood_type'] ?? 'Unknown') ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="label">Allergies</td>
                    <td><?= nl2br(htmlspecialchars($medicalRecord['allergies'] ?? 'None recorded')) ?></td>
                </tr>
                <tr>
                    <td class="label">Past Medical History</td>
                    <td><?= nl2br(htmlspecialchars($medicalRecord['past_medical_history'] ?? 'None recorded')) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Appointment History -->
    <div class="brutal-block">
        <div class="brutal-block-header">
            <h2>Appointment History</h2>
        </div>
        <div class="brutal-block-content">
            <?php if (empty($appointments)): ?>
                <p style="font-size: 14px; font-style: italic;">No appointments found.</p>
            <?php else: ?>
                <table class="appointments">
                    <thead>
                        <tr>
                            <th width="20%">Date & Time</th>
                            <th width="25%">Specialist</th>
                            <th width="25%">Clinic</th>
                            <th width="15%">Reason</th>
                            <th width="15%">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appt): ?>
                            <?php 
                                $statusClass = 'status-' . strtolower($appt['status']); 
                            ?>
                            <tr>
                                <td><?= date('M j, Y', strtotime($appt['start_time'])) ?><br><small><?= date('g:i A', strtotime($appt['start_time'])) ?></small></td>
                                <td>
                                    <strong><?= htmlspecialchars($appt['doctor_name']) ?></strong><br>
                                    <small><?= htmlspecialchars($appt['specialty']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($appt['clinic_name']) ?></td>
                                <td><?= htmlspecialchars($appt['reason']) ?></td>
                                <td>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <?= htmlspecialchars($appt['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="footer">
        Confidential Medical Document &bull; Scott Jones Medical &bull; For intended recipient only.
    </div>

</body>
</html>