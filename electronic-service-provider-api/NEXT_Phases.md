ext Steps Plan
Phase 1: Frontend Expansion (Priority: High)
#	Task	Description
1.1	Admin Dashboard	Full admin panel with user/service/booking management
1.2	Service Browsing	Customer-facing service catalog with search/filter
1.3	Booking Flow	Multi-step booking: select service → address → date → confirm
1.4	Payment Page	UPI/Card/Cash payment selection with status tracking
1.5	Technician Panel	Technician dashboard showing assigned jobs, accept/reject
1.6	Invoice Download	PDF invoice generation and download
1.7	Notifications UI	Real-time notification bell with mark read
Phase 2: Core Features (Priority: High)
#	Task	Description
2.1	File Upload	Profile images, service images, technician documents
2.2	Email Notifications	Send booking confirmation, status updates via email
2.3	SMS Notifications	OTP verification, booking alerts via SMS
2.4	Search & Filter	Full-text search for services, location-based filtering
2.5	Booking Cancellation	Customer cancellation with refund workflow
Phase 3: Payment & Billing (Priority: Medium)
#	Task	Description
3.1	Razorpay/Stripe	Real payment gateway integration
3.2	Invoice PDF	Generate downloadable PDF invoices
3.3	Refund System	Process refunds for cancelled bookings
3.4	Wallet System	Customer wallet with top-up and auto-deduct
Phase 4: Quality & Security (Priority: Medium)
#	Task	Description
4.1	PHPUnit Tests	Unit and feature tests for all endpoints
4.2	Swagger Docs	OpenAPI/Swagger auto-generated API documentation
4.3	Rate Limiting	API throttling per user/endpoint
4.4	Input Sanitization	XSS/injection prevention hardening
4.5	Audit Logs	Track all admin actions with IP logging
Phase 5: DevOps & Deployment (Priority: Low)
#	Task	Description
5.1	Docker Setup	Docker Compose for API + MySQL + Nginx
5.2	CI/CD Pipeline	GitHub Actions for auto-deploy
5.3	Staging Environment	Separate staging server setup
5.4	Monitoring	Error tracking (Sentry), uptime monitoring
5.5	Backup System	Automated MySQL backups
Core Features - Implementation Plan
2.1 File Upload
What: Upload profile images, service images, technician documents (Aadhaar, PAN, license, certificates)

Implementation:

routes/api.php:
  POST /api/upload/profile-image      → AuthController@uploadProfileImage
  POST /api/upload/service-image/{id} → ServiceController@uploadImage
  POST /api/upload/technician-doc/{id}→ TechnicianController@uploadDocument

storage:
  app/public/uploads/profiles/        → User profile images
  app/public/uploads/services/        → Service images
  app/public/uploads/technicians/     → Technician documents

Controller logic:
  - Validate file type (jpg, png, pdf)
  - Validate file size (max 5MB images, 10MB docs)
  - Generate unique filename
  - Store in appropriate directory
  - Update database record
  - Return file URL
Files to create/modify:

app/Http/Controllers/Api/UploadController.php
Update UserController, ServiceController, TechnicianController
Add routes to routes/api.php
2.2 Email Notifications
What: Send booking confirmation, status updates, payment receipts via email

Implementation:

config/mail.php:
  - Configure SMTP (Gmail/SendGrid/Mailgun)

app/Mail/:
  BookingConfirmedMail.php      → Booking confirmation email
  BookingStatusMail.php         → Status change notification
  PaymentReceiptMail.php        → Payment receipt
  WelcomeMail.php               → New user welcome

app/Observers/:
  BookingObserver.php           → Auto-send email on booking events
  PaymentObserver.php           → Auto-send email on payment success

Notification flow:
  1. Customer creates booking → BookingConfirmedMail
  2. Admin confirms → BookingStatusMail (confirmed)
  3. Technician assigned → BookingStatusMail (assigned)
  4. Payment received → PaymentReceiptMail
  5. Booking completed → BookingStatusMail (completed)
Files to create:

app/Mail/BookingConfirmedMail.php
app/Mail/BookingStatusMail.php
app/Mail/PaymentReceiptMail.php
app/Mail/WelcomeMail.php
app/Observers/BookingObserver.php
app/Observers/PaymentObserver.php
Update app/Providers/AppServiceProvider.php (register observers)
2.3 SMS Notifications
What: OTP verification, booking alerts via SMS

Implementation:

config/services.php:
  sms:
    provider: "twilio" or "msg91"
    sid: env('SMS_SID')
    token: env('SMS_TOKEN')
    from: env('SMS_FROM')

app/Services/SmsService.php:
  - send($phone, $message)
  - sendOtp($phone, $otp)
  - sendBookingAlert($phone, $booking)

app/Http/Controllers/Api/AuthController.php:
  POST /api/verify-otp    → Verify phone OTP
  POST /api/resend-otp    → Resend OTP

OTP flow:
  1. Register → generate 6-digit OTP → store in cache → send SMS
  2. Verify OTP → mark phone as verified
  3. Booking status changes → send SMS alert
Files to create:

app/Services/SmsService.php
app/Services/OtpService.php
Update AuthController.php
2.4 Search & Filter
What: Full-text search for services, location-based filtering

Implementation:

GET /api/services?search=cleaning&category_id=1&min_price=500&max_price=2000&city=Mumbai

ServiceController@index:
  - search: WHERE service_name LIKE '%query%' OR description LIKE '%query%'
  - category_id: WHERE category_id = X
  - min_price: WHERE base_price >= X
  - max_price: WHERE base_price <= X
  - city: WHERE category has services in that city (via addresses)
  - sort_by: price_asc, price_desc, newest, rating
  - per_page: pagination

GET /api/services/nearby?lat=19.07&lng=72.87&radius=10km
  - Haversine formula for distance calculation
  - Return services sorted by distance
Files to modify:

app/Http/Controllers/Api/ServiceController.php (update index method)
2.5 Booking Cancellation
What: Customer cancellation with refund workflow

Implementation:

PUT /api/bookings/{id}/cancel
  Body: { "reason": "Change of plans" }

Validation:
  - Only customer can cancel their own booking
  - Cannot cancel if status is 'completed' or 'cancelled'
  - Cannot cancel if technician is already in_progress
  - Must provide cancellation reason

Cancellation logic:
  1. Update booking_status → 'cancelled'
  2. Store cancelled_reason
  3. If payment_status === 'paid':
     - Create refund record
     - Update payment_status → 'refunded'
  4. Release technician assignment
  5. Send cancellation email/SMS
  6. Log cancellation in booking_status_logs

Refund flow:
  - If paid via UPI/Card → initiate gateway refund
  - If paid via cash → mark as manual refund needed
  - Track refund status in payments table
Files to modify:

app/Http/Controllers/Api/BookingController.php (add cancel method)
routes/api.php (add cancel route)
Implementation Order
Week 1: File Upload + Search/Filter
  Day 1-2: File upload controller + storage setup
  Day 3-4: Search/filter in ServiceController
  Day 5: Test and fix

Week 2: Email Notifications
  Day 1-2: Mail classes + templates
  Day 3-4: Observers + event listeners
  Day 5: Test email flow

Week 3: SMS + Cancellation
  Day 1-2: SMS service + OTP
  Day 3-4: Booking cancellation + refund
  Day 5: Test and fix