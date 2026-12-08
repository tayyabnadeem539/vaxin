<?php
/**
 * VAXIN — Premium Healthcare Email Templates
 * Responsive HTML + Plain Text Email Templates for Admin Approval & Vaccination Completion
 */

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/../config/mail.php';

/**
 * Common Base Styles for Email Templates
 */
function get_email_base_styles() {
    return [
        'teal'         => '#147D8A',
        'teal_dark'    => '#0F5F69',
        'teal_light'   => '#EAF5F6',
        'navy'         => '#172238',
        'navy_light'   => '#22314E',
        'bg_page'      => '#F7F9FB',
        'bg_card'      => '#FFFFFF',
        'border'       => '#E5EAF0',
        'text_primary' => '#172238',
        'text_muted'   => '#687589',
        'success'      => '#059669',
        'success_bg'   => '#ECFDF5'
    ];
}

/**
 * 1. Admin Approval Email Template
 * 
 * @param array $data [
 *   'guardian_name', 'child_name', 'vaccine_name', 'appointment_date',
 *   'appointment_time', 'hospital_name', 'appointment_code', 'admin_note'
 * ]
 * @return array ['subject' => string, 'html' => string, 'text' => string]
 */
function build_admin_approval_email(array $data) {
    $s = get_email_base_styles();
    
    $guardian_name    = htmlspecialchars($data['guardian_name'] ?? 'Guardian');
    $child_name       = htmlspecialchars($data['child_name'] ?? 'Child');
    $vaccine_name     = htmlspecialchars($data['vaccine_name'] ?? 'Vaccine');
    $appointment_code = htmlspecialchars($data['appointment_code'] ?? 'APT-000');
    $hospital_name    = htmlspecialchars($data['hospital_name'] ?? 'Accredited Hospital');
    $admin_note       = !empty($data['admin_note']) ? htmlspecialchars($data['admin_note']) : null;
    
    $date_formatted   = !empty($data['appointment_date']) ? date('l, d F Y', strtotime($data['appointment_date'])) : 'To Be Scheduled';
    $time_formatted   = !empty($data['appointment_time']) ? date('h:i A', strtotime($data['appointment_time'])) : 'Regular Clinic Hours';

    $portal_url       = get_absolute_url('parent/my_appointments.php');
    $subject          = "Your VAXIN Vaccination Request Has Been Approved!";

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$subject}</title>
</head>
<body style="margin: 0; padding: 0; background-color: {$s['bg_page']}; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: {$s['text_primary']};">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: {$s['bg_page']}; padding: 32px 16px;">
        <tr>
            <td align="center">
                <!-- Main Container (max-width: 600px) -->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: {$s['bg_card']}; border: 1px solid {$s['border']}; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(23, 34, 56, 0.06);">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background: linear-gradient(135deg, {$s['navy']} 0%, {$s['navy_light']} 100%); padding: 32px 36px; border-bottom: 3px solid {$s['teal']};">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td>
                                        <table border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="background-color: {$s['teal']}; border-radius: 10px; width: 40px; height: 40px; text-align: center; vertical-align: middle;">
                                                    <span style="color: #ffffff; font-size: 20px; font-weight: bold; line-height: 40px;">&#10010;</span>
                                                </td>
                                                <td style="padding-left: 12px;">
                                                    <span style="color: #ffffff; font-size: 22px; font-weight: 800; letter-spacing: 0.5px;">VAXIN<span style="color: #43D1E5;">.</span></span>
                                                    <span style="display: block; color: rgba(255, 255, 255, 0.7); font-size: 11px; text-transform: uppercase; letter-spacing: 1px;">National Immunization Authority</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right">
                                        <span style="background-color: rgba(20, 125, 138, 0.25); border: 1px solid {$s['teal']}; color: #43D1E5; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
                                            &#10003; Approved
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 36px 36px 28px 36px;">
                            <h1 style="color: {$s['teal']}; font-size: 22px; font-weight: 800; margin: 0 0 14px 0; line-height: 1.3;">
                                Vaccination Request Approved &amp; Hospital Forwarded
                            </h1>
                            <p style="font-size: 15px; line-height: 1.6; color: {$s['text_primary']}; margin: 0 0 16px 0;">
                                Dear <strong>{$guardian_name}</strong>,
                            </p>
                            <p style="font-size: 15px; line-height: 1.6; color: {$s['text_primary']}; margin: 0 0 24px 0;">
                                Good news! Your child's vaccination request has been <strong>successfully approved</strong> by VAXIN Central Authority and forwarded to the selected hospital. The hospital will now process your appointment. You can log in to your VAXIN Parent Portal to track its status.
                            </p>

                            <!-- Key Appointment Details Table -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: {$s['bg_page']}; border: 1px solid {$s['border']}; border-radius: 12px; margin-bottom: 24px; overflow: hidden;">
                                <tr>
                                    <td colspan="2" style="background-color: {$s['teal_light']}; padding: 12px 18px; border-bottom: 1px solid {$s['border']};">
                                        <span style="color: {$s['teal']}; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;">
                                            Official Request Verification Details
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; width: 38%; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Child Full Name:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 700; color: {$s['text_primary']};">{$child_name}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Target Vaccine:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 700; color: {$s['teal']};">{$vaccine_name}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Accredited Facility:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 600; color: {$s['text_primary']};">{$hospital_name}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Date &amp; Time:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 600; color: {$s['text_primary']};">{$date_formatted} &middot; {$time_formatted}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Reference Code:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 700; font-family: monospace; color: {$s['navy']};">{$appointment_code}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Current Status:</td>
                                    <td style="padding: 12px 18px; font-size: 13px; font-weight: 700; color: {$s['success']};">
                                        &#9679; Approved &amp; Forwarded to Hospital Queue
                                    </td>
                                </tr>
                            </table>

HTML;

    // Optional Admin Note Block
    if ($admin_note) {
        $html .= <<<HTML
                            <div style="background-color: #FEF3C7; border-left: 4px solid #F59E0B; padding: 14px 18px; border-radius: 6px; margin-bottom: 24px;">
                                <strong style="color: #92400E; font-size: 13px; display: block; margin-bottom: 4px;">Note from Health Administrator:</strong>
                                <span style="color: #78350F; font-size: 14px; line-height: 1.5;">{$admin_note}</span>
                            </div>
HTML;
    }

    $html .= <<<HTML
                            <!-- Hospital Next Stage Explanation -->
                            <div style="background-color: {$s['teal_light']}; border: 1px solid rgba(20, 125, 138, 0.2); border-radius: 12px; padding: 18px 20px; margin-bottom: 28px;">
                                <strong style="color: {$s['teal']}; font-size: 14px; display: block; margin-bottom: 6px;">
                                    &#9432; Next Steps at the Hospital
                                </strong>
                                <p style="margin: 0; font-size: 13px; line-height: 1.6; color: {$s['text_primary']};">
                                    The clinical team at <strong>{$hospital_name}</strong> has received your approved booking and will prepare the designated vaccine lot. Please arrive 10 minutes before your scheduled time slot with your child's <strong>Smart QR Health Card</strong> or Reference Code.
                                </p>
                            </div>

                            <!-- CTA Button -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td align="center" style="padding: 6px 0 16px 0;">
                                        <a href="{$portal_url}" target="_blank" style="background-color: {$s['teal']}; color: #ffffff; text-decoration: none; padding: 14px 34px; border-radius: 8px; font-size: 15px; font-weight: 700; display: inline-block; letter-spacing: 0.3px; box-shadow: 0 4px 12px rgba(20, 125, 138, 0.25);">
                                            Track Appointment in Parent Portal &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: {$s['bg_page']}; border-top: 1px solid {$s['border']}; padding: 24px 36px; text-align: center;">
                            <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 600; color: {$s['text_primary']};">
                                VAXIN &middot; Certified Childhood Immunization Management System
                            </p>
                            <p style="margin: 0 0 12px 0; font-size: 11px; color: {$s['text_muted']}; line-height: 1.5;">
                                This automated verification email was issued on behalf of the Central Health Authority.<br>
                                If you have questions regarding this booking, contact the hospital directly or access the VAXIN Parent Portal.
                            </p>
                            <p style="margin: 0; font-size: 11px; color: {$s['text_muted']};">
                                &copy; 2026 VAXIN. All healthcare data strictly protected under Medical Privacy Regulations.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

    // Clean Plain Text Fallback
    $text = "VAXIN — National Immunization Authority\n";
    $text .= "========================================================\n\n";
    $text .= "YOUR VAXIN VACCINATION REQUEST HAS BEEN APPROVED!\n\n";
    $text .= "Dear {$guardian_name},\n\n";
    $text .= "Good news! Your child's vaccination request has been successfully approved by VAXIN and forwarded to the selected hospital. The hospital will now process your appointment.\n\n";
    $text .= "APPOINTMENT DETAILS:\n";
    $text .= "- Child Name: {$child_name}\n";
    $text .= "- Target Vaccine: {$vaccine_name}\n";
    $text .= "- Healthcare Facility: {$hospital_name}\n";
    $text .= "- Date & Time: {$date_formatted} at {$time_formatted}\n";
    $text .= "- Reference Code: {$appointment_code}\n";
    $text .= "- Status: Approved & Forwarded to Hospital Queue\n";
    if ($admin_note) {
        $text .= "- Admin Note: {$admin_note}\n";
    }
    $text .= "\nNEXT STEPS:\n";
    $text .= "The hospital will handle the next stage of the appointment. Please arrive on time with your reference code.\n\n";
    $text .= "Track your appointment in the Parent Portal:\n{$portal_url}\n\n";
    $text .= "Best regards,\nVAXIN Health Authority\n";

    return [
        'subject' => $subject,
        'html'    => $html,
        'text'    => $text
    ];
}

/**
 * 2. Successful Vaccination Completed Email Template
 * 
 * @param array $data [
 *   'guardian_name', 'child_name', 'vaccine_name', 'dose_number',
 *   'target_disease', 'administered_date', 'hospital_name',
 *   'doctor_name', 'batch_number', 'appointment_code', 'child_id', 'parent_id'
 * ]
 * @return array ['subject' => string, 'html' => string, 'text' => string]
 */
function build_vaccination_completed_email(array $data) {
    $s = get_email_base_styles();
    
    $guardian_name     = htmlspecialchars($data['guardian_name'] ?? 'Guardian');
    $child_name        = htmlspecialchars($data['child_name'] ?? 'Child');
    $vaccine_name      = htmlspecialchars($data['vaccine_name'] ?? 'Vaccine');
    $dose_number       = (int)($data['dose_number'] ?? 1);
    $target_disease    = htmlspecialchars($data['target_disease'] ?? 'Pediatric Prevention');
    $hospital_name     = htmlspecialchars($data['hospital_name'] ?? 'Hospital Facility');
    $doctor_name       = !empty($data['doctor_name']) ? htmlspecialchars($data['doctor_name']) : 'Attending Pediatric Nurse / Clinician';
    $batch_number      = htmlspecialchars($data['batch_number'] ?? 'BATCH-VERIFIED');
    $appointment_code  = htmlspecialchars($data['appointment_code'] ?? 'APT-000');
    
    $date_formatted    = !empty($data['administered_date']) ? date('l, d F Y', strtotime($data['administered_date'])) : date('l, d F Y');

    // Secure cryptographic certificate token
    $child_id          = (int)($data['child_id'] ?? 0);
    $parent_id         = (int)($data['parent_id'] ?? 0);
    $cert_token        = generate_cert_token($child_id, $parent_id);

    // Direct, authorized certificate download / view URL
    $certificate_url   = get_absolute_url("parent/certificate.php?child_id={$child_id}&auth_token={$cert_token}&download=1");
    $milestones_url    = get_absolute_url("parent/milestones.php?child_id={$child_id}");

    $subject           = "Vaccination Successfully Completed – {$child_name} | VAXIN";

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$subject}</title>
</head>
<body style="margin: 0; padding: 0; background-color: {$s['bg_page']}; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: {$s['text_primary']};">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: {$s['bg_page']}; padding: 32px 16px;">
        <tr>
            <td align="center">
                <!-- Main Container (max-width: 600px) -->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: {$s['bg_card']}; border: 1px solid {$s['border']}; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(23, 34, 56, 0.06);">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background: linear-gradient(135deg, {$s['navy']} 0%, {$s['teal_dark']} 100%); padding: 32px 36px; border-bottom: 3px solid {$s['teal']};">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td>
                                        <table border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="background-color: {$s['teal']}; border-radius: 10px; width: 40px; height: 40px; text-align: center; vertical-align: middle;">
                                                    <span style="color: #ffffff; font-size: 20px; font-weight: bold; line-height: 40px;">&#10003;</span>
                                                </td>
                                                <td style="padding-left: 12px;">
                                                    <span style="color: #ffffff; font-size: 22px; font-weight: 800; letter-spacing: 0.5px;">VAXIN<span style="color: #43D1E5;">.</span></span>
                                                    <span style="display: block; color: rgba(255, 255, 255, 0.7); font-size: 11px; text-transform: uppercase; letter-spacing: 1px;">Official Health Certificate</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right">
                                        <span style="background-color: #059669; color: #ffffff; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                                            &#10003; Completed
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 36px 36px 28px 36px;">
                            <h1 style="color: {$s['teal']}; font-size: 22px; font-weight: 800; margin: 0 0 14px 0; line-height: 1.3;">
                                Vaccination Successfully Completed
                            </h1>
                            <p style="font-size: 15px; line-height: 1.6; color: {$s['text_primary']}; margin: 0 0 16px 0;">
                                Dear <strong>{$guardian_name}</strong>,
                            </p>
                            <p style="font-size: 15px; line-height: 1.6; color: {$s['text_primary']}; margin: 0 0 24px 0;">
                                <strong>Congratulations!</strong> We are pleased to inform you that your child <strong>{$child_name}</strong> has successfully completed their vaccination at <strong>{$hospital_name}</strong>. Your child's official vaccination record has been updated in VAXIN. You can now access and download the official vaccination certificate through your Parent Portal.
                            </p>

                            <!-- Certified Clinical Administration Table -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: {$s['bg_page']}; border: 1px solid {$s['border']}; border-radius: 12px; margin-bottom: 24px; overflow: hidden;">
                                <tr>
                                    <td colspan="2" style="background-color: {$s['teal_light']}; padding: 12px 18px; border-bottom: 1px solid {$s['border']};">
                                        <span style="color: {$s['teal']}; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;">
                                            Verified Administration Ledger
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; width: 38%; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Child Full Name:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 700; color: {$s['text_primary']};">{$child_name}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Vaccine &amp; Dose:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 700; color: {$s['teal']};">
                                        {$vaccine_name} <span style="background-color: #E5EAF0; color: {$s['navy']}; padding: 2px 8px; border-radius: 4px; font-size: 11px; margin-left: 6px;">Dose {$dose_number}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Disease Protection:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; color: {$s['text_primary']};">{$target_disease}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Vaccination Date:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 600; color: {$s['text_primary']};">{$date_formatted}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Administering Facility:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-weight: 600; color: {$s['text_primary']};">{$hospital_name}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Attending Clinician:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; color: {$s['text_primary']};">{$doctor_name}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Lot / Batch Code:</td>
                                    <td style="padding: 12px 18px; border-bottom: 1px solid {$s['border']}; font-size: 14px; font-family: monospace; font-weight: 700; color: {$s['navy']};">{$batch_number}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 18px; color: {$s['text_muted']}; font-size: 13px; font-weight: 600;">Registry Status:</td>
                                    <td style="padding: 12px 18px; font-size: 13px; font-weight: 700; color: {$s['success']};">
                                        &#10003; Certified &amp; Recorded in National Registry
                                    </td>
                                </tr>
                            </table>

                            <!-- Certificate Download Highlight Box -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: {$s['teal_light']}; border: 2px dashed {$s['teal']}; border-radius: 12px; margin-bottom: 26px;">
                                <tr>
                                    <td style="padding: 24px 20px; text-align: center;">
                                        <div style="font-size: 26px; line-height: 1; margin-bottom: 8px;">&#128220;</div>
                                        <strong style="color: {$s['teal']}; font-size: 16px; display: block; margin-bottom: 6px;">
                                            Official Digital Vaccination Certificate Ready
                                        </strong>
                                        <p style="margin: 0 0 18px 0; font-size: 13px; line-height: 1.5; color: {$s['text_primary']}; max-width: 440px; margin-left: auto; margin-right: auto;">
                                            Your child's verifiable certificate has been cryptographically signed and archived. Tap below to download or print your child's official certificate.
                                        </p>
                                        
                                        <!-- Prominent Download Button -->
                                        <a href="{$certificate_url}" target="_blank" style="background-color: {$s['teal']}; color: #ffffff; text-decoration: none; padding: 14px 34px; border-radius: 8px; font-size: 15px; font-weight: 800; display: inline-block; letter-spacing: 0.3px; box-shadow: 0 6px 16px rgba(20, 125, 138, 0.3);">
                                            &#128190; Download Vaccination Certificate
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Secondary Milestone Link -->
                            <p style="text-align: center; margin: 0 0 10px 0; font-size: 13px; color: {$s['text_muted']};">
                                Want to track future doses? 
                                <a href="{$milestones_url}" target="_blank" style="color: {$s['teal']}; font-weight: 700; text-decoration: underline;">
                                    View Child Health Journey &amp; Milestones &rarr;
                                </a>
                            </p>

                        </td>
                    </tr>

                    <!-- Footer with Aftercare Reassurance -->
                    <tr>
                        <td style="background-color: {$s['bg_page']}; border-top: 1px solid {$s['border']}; padding: 24px 36px; text-align: center;">
                            <div style="background-color: #ffffff; border: 1px solid {$s['border']}; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; text-align: left;">
                                <strong style="color: {$s['navy']}; font-size: 12px; display: block; margin-bottom: 2px;">
                                    &#128161; Normal Post-Vaccination Care:
                                </strong>
                                <span style="color: {$s['text_muted']}; font-size: 11px; line-height: 1.5;">
                                    Mild fussiness or low-grade warmth is a normal sign of immune activation. Keep your baby hydrated and comfortable. Check your VAXIN AI Health Assistant for pediatrician-approved aftercare tips.
                                </span>
                            </div>

                            <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 600; color: {$s['text_primary']};">
                                VAXIN &middot; Certified Childhood Immunization Management System
                            </p>
                            <p style="margin: 0 0 8px 0; font-size: 11px; color: {$s['text_muted']};">
                                Security Hash: <span style="font-family: monospace;">{$appointment_code}</span> &middot; Tamper-Proof Cryptographic Verification
                            </p>
                            <p style="margin: 0; font-size: 11px; color: {$s['text_muted']};">
                                &copy; 2026 VAXIN. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

    // Plain Text Fallback
    $text = "VAXIN — National Immunization Authority\n";
    $text .= "========================================================\n\n";
    $text .= "VACCINATION SUCCESSFULLY COMPLETED — {$child_name} | VAXIN\n\n";
    $text .= "Dear {$guardian_name},\n\n";
    $text .= "Congratulations! We are pleased to inform you that your child's vaccination has been successfully completed at the hospital. Your child's vaccination record has been updated in VAXIN. You can now access and download the official vaccination certificate through your Parent Portal.\n\n";
    $text .= "VACCINATION RECORD DETAILS:\n";
    $text .= "- Child Name: {$child_name}\n";
    $text .= "- Vaccine: {$vaccine_name} (Dose {$dose_number})\n";
    $text .= "- Target Disease: {$target_disease}\n";
    $text .= "- Date Administered: {$date_formatted}\n";
    $text .= "- Administering Facility: {$hospital_name}\n";
    $text .= "- Attending Clinician: {$doctor_name}\n";
    $text .= "- Batch Lot: {$batch_number}\n";
    $text .= "- Reference Code: {$appointment_code}\n";
    $text .= "- Status: Completed & Certified\n\n";
    $text .= "DOWNLOAD YOUR OFFICIAL VACCINATION CERTIFICATE:\n";
    $text .= "{$certificate_url}\n\n";
    $text .= "View milestones and upcoming appointments:\n";
    $text .= "{$milestones_url}\n\n";
    $text .= "Best regards,\nVAXIN Health Authority\n";

    return [
        'subject' => $subject,
        'html'    => $html,
        'text'    => $text
    ];
}
