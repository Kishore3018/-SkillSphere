<?php
declare(strict_types=1);

// Core app settings
const APP_NAME = 'SkillSphere';
const APP_ENV = 'local';
const BASE_URL = '/TalentMatrix/';
const APP_TIMEZONE = 'Asia/Kolkata';

// Database settings
const DB_HOST = '127.0.0.1';
const DB_NAME = 'talentmatrix';
const DB_USER = 'root';
const DB_PASS = '';
const DB_PORT = 3306;

// Security settings
const SESSION_NAME = 'skillsphere_session';
const SESSION_SECURE = false; // Set true on HTTPS
const SESSION_HTTP_ONLY = true;
const SESSION_SAMESITE = 'Lax';
const PASSWORD_MIN_LENGTH = 8;
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

// Uploads
const UPLOAD_DIR = __DIR__ . '/../assets/uploads';
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5MB
const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const ALLOWED_DOC_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];
const ALLOWED_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp'];
const ALLOWED_DOC_EXT = ['pdf', 'jpg', 'jpeg', 'png'];

// Email
const MAIL_FROM = 'noreply@skillsphere.local';
const MAIL_FROM_NAME = 'SkillSphere';
const MAIL_HOST = 'smtp.example.com';
const MAIL_PORT = 587;
const MAIL_USER = 'smtp_user';
const MAIL_PASS = 'smtp_pass';
const MAIL_ENCRYPTION = 'tls';
