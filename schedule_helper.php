<?php
// schedule_helper.php

/**
 * Parses a time range string (e.g., "09:00 AM - 10:00 AM" or "12:00 PM - 1:00 PM")
 * and returns the start and end times in minutes since midnight.
 */
function parseTimeRange($timeRangeStr) {
    $parts = explode('-', $timeRangeStr);
    if (count($parts) !== 2) {
        return null;
    }
    $startStr = trim($parts[0]);
    $endStr = trim($parts[1]);
    
    $start = strtotime($startStr);
    $end = strtotime($endStr);
    
    if (!$start || !$end) {
        return null;
    }
    
    $startMin = intval(date('H', $start)) * 60 + intval(date('i', $start));
    $endMin = intval(date('H', $end)) * 60 + intval(date('i', $end));
    
    // Handle midnight crossing
    if ($endMin < $startMin) {
        $endMin += 24 * 60;
    }
    
    return ['start' => $startMin, 'end' => $endMin];
}

/**
 * Checks if two time ranges overlap.
 */
function isTimeOverlap($range1, $range2) {
    return $range1['start'] < $range2['end'] && $range1['end'] > $range2['start'];
}

/**
 * Checks if a user has a conflict when joining a class.
 * Returns a message string if there is a conflict, or false if no conflict.
 */
function checkClassConflict($pdo, $user_id, $class_id) {
    // Get target class details
    $stmt = $pdo->prepare("SELECT name, schedule_days, schedule_time FROM classes WHERE class_id = ?");
    $stmt->execute([$class_id]);
    $targetClass = $stmt->fetch();
    if (!$targetClass) {
        return false;
    }
    
    $targetDays = array_map('trim', explode(',', $targetClass['schedule_days']));
    $targetRange = parseTimeRange($targetClass['schedule_time']);
    if (!$targetRange) {
        return false;
    }
    
    // 1. Check against other active classes the user is enrolled in
    $stmtClasses = $pdo->prepare("
        SELECT c.class_id, c.name, c.schedule_days, c.schedule_time 
        FROM user_classes uc
        JOIN classes c ON uc.class_id = c.class_id
        WHERE uc.user_id = ? AND uc.status = 'active' AND c.class_id != ?
    ");
    $stmtClasses->execute([$user_id, $class_id]);
    $userClasses = $stmtClasses->fetchAll();
    
    foreach ($userClasses as $uc) {
        $ucDays = array_map('trim', explode(',', $uc['schedule_days']));
        $intersectDays = array_intersect($targetDays, $ucDays);
        if (!empty($intersectDays)) {
            $ucRange = parseTimeRange($uc['schedule_time']);
            if ($ucRange && isTimeOverlap($targetRange, $ucRange)) {
                return "You are already enrolled in class '{$uc['name']}' which runs on " . implode(', ', $intersectDays) . " at {$uc['schedule_time']}.";
            }
        }
    }
    
    // 2. Check against upcoming confirmed/pending trainer bookings of the user
    $stmtBookings = $pdo->prepare("
        SELECT id, trainer_name, booking_date, booking_time 
        FROM bookings
        WHERE user_id = ? AND booking_date >= CURDATE() AND status IN ('confirmed', 'pending')
    ");
    $stmtBookings->execute([$user_id]);
    $bookings = $stmtBookings->fetchAll();
    
    foreach ($bookings as $b) {
        $bookingDay = date('D', strtotime($b['booking_date']));
        if (in_array($bookingDay, $targetDays)) {
            // A trainer booking slot is 1 hour long (60 mins)
            $bookingStart = strtotime($b['booking_time']);
            if ($bookingStart) {
                $startMin = intval(date('H', $bookingStart)) * 60 + intval(date('i', $bookingStart));
                $endMin = $startMin + 60; // 1 hour duration
                $bookingRange = ['start' => $startMin, 'end' => $endMin];
                
                if (isTimeOverlap($targetRange, $bookingRange)) {
                    return "You have a personal training session with Coach {$b['trainer_name']} booked on {$b['booking_date']} ({$bookingDay}) at " . date('g:i A', $bookingStart) . ".";
                }
            }
        }
    }
    
    return false;
}

/**
 * Checks if a user has a conflict when booking a trainer session.
 * Returns a message string if there is a conflict, or false if no conflict.
 */
function checkTrainerBookingConflict($pdo, $user_id, $booking_date, $booking_time_str) {
    // Prepare the proposed range
    $timeObj = DateTime::createFromFormat('g:i A', $booking_time_str);
    if (!$timeObj) {
        return "Invalid time format.";
    }
    $startMin = intval($timeObj->format('H')) * 60 + intval($timeObj->format('i'));
    $endMin = $startMin + 60; // 1 hour duration
    $proposedRange = ['start' => $startMin, 'end' => $endMin];
    
    $proposedDay = date('D', strtotime($booking_date));
    
    // 1. Check against other confirmed/pending trainer bookings of the user on the same date
    $stmtBookings = $pdo->prepare("
        SELECT id, trainer_name, booking_time 
        FROM bookings
        WHERE user_id = ? AND booking_date = ? AND status IN ('confirmed', 'pending')
    ");
    $stmtBookings->execute([$user_id, $booking_date]);
    $userBookings = $stmtBookings->fetchAll();
    
    foreach ($userBookings as $b) {
        $bStart = strtotime($b['booking_time']);
        if ($bStart) {
            $bStartMin = intval(date('H', $bStart)) * 60 + intval(date('i', $bStart));
            $bEndMin = $bStartMin + 60;
            $bRange = ['start' => $bStartMin, 'end' => $bEndMin];
            
            if (isTimeOverlap($proposedRange, $bRange)) {
                return "You already have a personal training session with Coach {$b['trainer_name']} booked at " . date('g:i A', $bStart) . " on this date.";
            }
        }
    }
    
    // 2. Check against active classes the user is enrolled in
    $stmtClasses = $pdo->prepare("
        SELECT c.name, c.schedule_days, c.schedule_time 
        FROM user_classes uc
        JOIN classes c ON uc.class_id = c.class_id
        WHERE uc.user_id = ? AND uc.status = 'active'
    ");
    $stmtClasses->execute([$user_id]);
    $userClasses = $stmtClasses->fetchAll();
    
    foreach ($userClasses as $uc) {
        $ucDays = array_map('trim', explode(',', $uc['schedule_days']));
        if (in_array($proposedDay, $ucDays)) {
            $ucRange = parseTimeRange($uc['schedule_time']);
            if ($ucRange && isTimeOverlap($proposedRange, $ucRange)) {
                return "You have a class '{$uc['name']}' scheduled at {$uc['schedule_time']} on " . implode(', ', $ucDays) . ".";
            }
        }
    }
    
    return false;
}
