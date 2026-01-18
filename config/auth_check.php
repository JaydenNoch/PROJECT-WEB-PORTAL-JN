<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function proteksiMHS() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
        header("Location: ../index.php"); 
        exit;
    }
}

function proteksiDosen() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
        header("Location: ../index.php");
        exit;
    }
}