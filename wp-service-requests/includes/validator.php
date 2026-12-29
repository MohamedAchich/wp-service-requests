<?php
/** Pure validation / sanitising, no WordPress calls, so it is unit-testable without WordPress. */
function wsr_validate(array $in): array {
    $email = trim((string)($in['email'] ?? ''));
    $subject = trim(strip_tags((string)($in['subject'] ?? '')));
    $details = trim(strip_tags((string)($in['details'] ?? '')));
    $errors = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'A valid email is required.'; }
    if ($subject === '' || mb_strlen($subject) > 120) { $errors[] = 'Subject is required (max 120 characters).'; }
    if (mb_strlen($details) < 10) { $errors[] = 'Please describe the problem (at least 10 characters).'; }
    return $errors ? ['errors' => $errors] : ['email' => strtolower($email), 'subject' => $subject, 'details' => $details];
}
