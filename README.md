# LCA-Course2-Core-Project

# ModernTech Solutions – HR System (Course 2 Project)

A database-driven HR management system built for Phase 2 of the ModernTech Solutions project.  
The system provides employee management, time-off requests, and payroll records through a secure API and a Vue.js frontend.

## Tech Stack

- **Frontend:** Vue 3 + Vite + Vue Router
- **Backend:** PHP 8
- **Database:** MySQL (port 3307)
- **Server:** XAMPP (Apache + MySQL)
- **Authentication:** PHP sessions with `password_hash()` / `password_verify()`
- **Database Access:** PDO with prepared statements

## Features

- Secure user authentication (login/logout)
- Role-based access (HR and manager roles)
- Employee CRUD operations
- Department management
- Time-off request submission
- Time-off approval and rejection
- Payroll record management
- Server-side validation for all forms
- Structured JSON error responses
- Live data from MySQL (no dummy data)

## Project Structure

```text
moderntech-frontend          # Vue frontend
├── index.html
├── package.json
├── vite.config.js
└── src
    ├── main.js
    ├── App.vue
    ├── router
    │   └── index.js
    ├── services
    │   └── api.js
    └── views
        ├── Login.vue
        ├── Dashboard.vue
        ├── Employees.vue
        ├── TimeOff.vue
        └── Payroll.vue

moderntech-api               # PHP backend
├── .env
├── database.sql
├── create-user.php
└── public
    ├── index.php
    └── .htaccess
```

## Prerequisites

- XAMPP installed (Apache + MySQL)
- MySQL configured to run on port **3307**
- Node.js (LTS) and npm installed
- Git (optional, for version control)

## Backend Setup

1. **Start XAMPP services**
   - Open XAMPP Control Panel.
   - Start **Apache** and **MySQL**.

2. **Place the backend**
   - Copy the `moderntech-api` folder into:
     ```text
     C:\xampp\htdocs\moderntech-api
     ```

3. **Create the database**
   - Open phpMyAdmin:
     ```text
     http://localhost/phpmyadmin
     ```
   - Create a new database named:
     ```text
     moderntech_hr
     ```
   - Import `database.sql` into this database.

   Alternatively, from Git Bash:

   ```bash
   cd C:\xampp\htdocs\moderntech-api
   /c/xampp/mysql/bin/mysql.exe -u root -p -P 3307 < database.sql
   ```

4. **Configure environment**
   - In `moderntech-api`, create a `.env` file:

     ```env
     DB_HOST=127.0.0.1
     DB_PORT=3307
     DB_NAME=moderntech_hr
     DB_USER=root
     DB_PASS=

     APP_ORIGIN=http://localhost:5173
     ```

5. **Create a user**
   - From Git Bash:
     ```bash
     cd C:\xampp\htdocs\moderntech-api
     /c/xampp/php/php.exe create-user.php
     ```
   - Enter:
     - Email (e.g. `admin@moderntech.com`)
     - Password (at least 8 characters)
     - Role (`hr` or `manager`)

6. **Test the API**
   - Open in your browser:
     ```text
     http://localhost/moderntech-api/public/auth/me
     ```
   - You should see:
     ```json
     {
       "success": false,
       "message": "Authentication required",
       "errors": []
     }
     ```

## Frontend Setup

1. **Navigate to the frontend folder**

   ```bash
   cd C:\Users\YourName\Documents\moderntech-frontend
   ```

2. **Install dependencies**

   ```bash
   npm install
   ```

3. **Start the development server**

   ```bash
   npm run dev
   ```

   - Vite will show a URL, usually:
     ```text
     http://localhost:5173
     ```

4. **Open the app**
   - In your browser, go to:
     ```text
     http://localhost:5173
     ```

5. **Log in**
   - Use the credentials you created with `create-user.php`, for example:
     - Email: `admin@moderntech.com`
     - Password: `Admin12345`

## API Endpoints

Base URL:

```text
http://localhost/moderntech-api/public
```

| Method | Endpoint                | Description             | Permission    |
| ------ | ----------------------- | ----------------------- | ------------- |
| POST   | `/auth/login`           | Log in a user           | Public        |
| GET    | `/auth/me`              | Get current user        | Authenticated |
| POST   | `/auth/logout`          | Log out                 | Authenticated |
| GET    | `/departments`          | List departments        | Authenticated |
| POST   | `/departments`          | Create department       | HR            |
| GET    | `/employees`            | List employees          | Authenticated |
| POST   | `/employees`            | Create employee         | HR            |
| PUT    | `/employees/{id}`       | Update employee         | HR            |
| DELETE | `/employees/{id}`       | Delete employee         | HR            |
| GET    | `/time-off`             | List time-off requests  | Authenticated |
| POST   | `/time-off`             | Create time-off request | Authenticated |
| PATCH  | `/time-off/{id}/status` | Approve/reject request  | HR or manager |
| GET    | `/payroll`              | List payroll records    | Authenticated |
| POST   | `/payroll`              | Create payroll record   | HR            |

### Example Success Response

```json
{
  "success": true,
  "data": {
    "id": 1,
    "email": "admin@moderntech.com",
    "role": "hr"
  }
}
```

### Example Error Response

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": "A valid email address is required",
    "salary": "Salary must be a positive number"
  }
}
```

## Security

- Passwords are hashed using `password_hash()` and verified with `password_verify()`.
- All database queries use PDO prepared statements.
- Credentials and secrets are stored in `.env` and excluded from Git via `.gitignore`.
- Server-side validation is applied before any database operation.
- Role-based access control restricts actions to HR and managers.

## Testing Checklist

Use this to verify your system before submission:

1. **Authentication**
   - Log in with correct credentials.
   - Attempt login with incorrect password.
   - Visit protected pages without logging in.
   - Log out and confirm protected pages redirect to login.

2. **Employees**
   - View the employee list.
   - Create a new employee.
   - Refresh the page and confirm the employee persists.
   - Edit an employee.
   - Delete an employee.
   - Try creating an employee with a duplicate email.

3. **Time-Off**
   - Submit a new time-off request.
   - Confirm its initial status is `pending`.
   - Approve a pending request.
   - Reject a pending request.
   - Confirm status updates immediately in the database.

4. **Payroll**
   - View payroll records.
   - Add a new payroll record.
   - Confirm net salary is calculated by MySQL.

5. **Validation**
   - Submit forms with empty fields.
   - Use invalid email addresses.
   - Use negative salary values.
   - Use invalid date ranges for time-off and payroll.

## Running the Full System

1. Start **Apache** and **MySQL** in XAMPP.
2. Ensure the backend is in:
   ```text
   C:\xampp\htdocs\moderntech-api
   ```
3. Ensure the frontend is in:
   ```text
   C:\Users\YourName\Documents\moderntech-frontend
   ```
4. In a terminal:
   ```bash
   cd C:\Users\YourName\Documents\moderntech-frontend
   npm run dev
   ```
5. Open:
   ```text
   http://localhost:5173
   ```
6. Log in and test all modules.

## Future Enhancements (Optional / Bonus)

- Deploy the backend to a cloud platform (e.g. Railway, Render).
- Deploy the frontend to Vercel or Netlify.
- Add a departments management UI.
- Add more detailed error messages and UI notifications.
- Add database transactions for multi-table operations.
- Add indexes for performance on large datasets.

## Authors

- Imaad Bassadien
- Life Choices Academy – YouthCode Off-Site, Course 2

## License

This project is created for educational purposes as part of the Life Choices Academy Course 2 core project.
