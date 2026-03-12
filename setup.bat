@echo off
echo ========================================
echo Appointment Booking System Setup
echo ========================================
echo.

echo Step 1: Installing dependencies...
call composer install
echo.

echo Step 2: Copying environment file...
copy .env.example .env
echo.

echo Step 3: Generating application key...
call php artisan key:generate
echo.

echo Step 4: Please update .env file with your database credentials
echo DB_DATABASE=appointment_booking
echo DB_USERNAME=root
echo DB_PASSWORD=your_password
echo QUEUE_CONNECTION=database
echo.
pause

echo Step 5: Running migrations...
call php artisan migrate
echo.

echo Step 6: Seeding database...
call php artisan db:seed
echo.

echo ========================================
echo Setup Complete!
echo ========================================
echo.
echo To start the application:
echo 1. php artisan serve
echo 2. php artisan queue:work (in separate terminal)
echo.
pause
