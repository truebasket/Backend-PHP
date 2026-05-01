# User Auth Flow API (Signup/Login/Forgot Password)

Version: 1.0
Last Updated: April 17, 2026

---

## Overview

This document covers the User authentication flow for:
1. New user signup and login
2. Existing user login
3. Forgot password via email OTP (static OTP for now)

Base URL:
http://localhost:8000/api

Authentication:
Bearer user token required only for protected endpoints (for example logout and profile APIs).

Headers:
Accept: application/json
Content-Type: application/json

---

## Scenario 1: New User Signup then Login

### 1) Signup
Endpoint:
POST /auth/signup

Request Body:
{
  "name": "Rahul Sharma",
  "email": "rahul@example.com",
  "phone": "9876543210",
  "password": "Password@123",
  "password_confirmation": "Password@123"
}

Response (201):
{
  "success": true,
  "message": "Account created successfully. Please login with mobile number and password.",
  "data": {
    "id": 101,
    "name": "Rahul Sharma",
    "email": "rahul@example.com",
    "phone": "9876543210",
    "status": "user"
  }
}

### 2) Login with mobile number and password
Endpoint:
POST /auth/login

Request Body:
{
  "phone": "9876543210",
  "password": "Password@123"
}

Response (200):
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 101,
      "name": "Rahul Sharma",
      "phone": "9876543210",
      "email": "rahul@example.com",
      "status": "user"
    },
    "token": "pronto_xxxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer"
  }
}

---

## Scenario 2: Existing User Login

### Login
Endpoint:
POST /auth/login

Request Body:
{
  "phone": "9876543210",
  "password": "Password@123"
}

Response (200):
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 101,
      "name": "Rahul Sharma",
      "phone": "9876543210",
      "email": "rahul@example.com",
      "status": "user"
    },
    "token": "pronto_xxxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer"
  }
}

Error Response (401):
{
  "success": false,
  "message": "Invalid mobile number or password."
}

Error Response (404):
{
  "success": false,
  "message": "User not registered. Please signup first."
}

---

## Scenario 3: Forgot Password Flow

Static OTP for now: 12345
OTP validity: 30 minutes

### 1) Send OTP to Email
Endpoint:
POST /auth/forgot-password/send-otp

Request Body:
{
  "email": "rahul@example.com"
}

Response (200):
{
  "success": true,
  "message": "OTP sent to email successfully.",
  "data": {
    "email": "rahul@example.com",
    "otp_expires_at": "2026-04-17 18:30:00"
  }
}

### 2) Verify OTP
Endpoint:
POST /auth/forgot-password/verify-otp

Request Body:
{
  "email": "rahul@example.com",
  "otp": "12345"
}

Response (200):
{
  "success": true,
  "message": "OTP verified successfully. You can now set a new password.",
  "data": {
    "email": "rahul@example.com",
    "otp_verified": true
  }
}

### 3) Reset Password
Endpoint:
POST /auth/forgot-password/reset-password

Request Body:
{
  "email": "rahul@example.com",
  "otp": "12345",
  "new_password": "NewPassword@123",
  "new_password_confirmation": "NewPassword@123"
}

Response (200):
{
  "success": true,
  "message": "Password changed successfully.",
  "data": {
    "email": "rahul@example.com"
  }
}

---

## Logout (Protected)

Endpoint:
POST /auth/logout

Headers:
Authorization: Bearer pronto_xxxxxxxxxxxxxxxxxxxxxxxxx

Response (200):
{
  "success": true,
  "message": "Logged out successfully"
}

---

## Legacy OTP Endpoints (Deprecated)

These are kept for backward compatibility with old app builds.

1) POST /auth/login-otp
2) POST /auth/verify-otp
3) POST /auth/resend-otp

Legacy test OTP: 123456
Legacy OTP validity: 30 minutes

---

## Quick Postman Sequence

1) POST /auth/signup
2) POST /auth/login
3) POST /auth/forgot-password/send-otp
4) POST /auth/forgot-password/verify-otp
5) POST /auth/forgot-password/reset-password
6) POST /auth/login (with new password)
