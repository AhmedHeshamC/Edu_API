# Educational Platform API By Ahmed Hesham

<p align="center">
    <a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a>
</p>

A comprehensive REST API for educational institutions built with Laravel 12, featuring role-based access control, course management, assignment workflows, and performance optimizations.

## 🎓 Features

### Core Functionality
- **User Management:** Registration, authentication with role-based access control
- **Course Management:** Create, view, and manage educational courses
- **Assignment System:** Create assignments with due dates and scoring
- **Student Enrollment:** Seamless course enrollment and management
- **Submission & Grading:** Submit assignments and receive grades with feedback
- **Role-Based Permissions:** Admin, Teacher, Student, and Teaching Assistant roles

### Performance & Security (Epic 6)
- **Redis Caching:** Optimized course listing with intelligent cache invalidation
- **API Rate Limiting:** Secure login protection with configurable limits
- **Repository Pattern:** Clean architecture for maintainable code
- **Database Optimization:** Efficient queries and relationships

### Technical Stack
- **Backend:** Laravel 12 PHP Framework
- **Database:** MySQL with Docker
- **Authentication:** Laravel Sanctum for API token authentication
- **Authorization:** Spatie Laravel Permission for RBAC
- **Caching:** Redis for performance optimization
- **Testing:** PHPUnit with comprehensive test coverage

## 🏗️ Architecture

### API Endpoints

#### Authentication
- `POST /api/v1/register` - User registration
- `POST /api/v1/login` - User authentication with rate limiting

#### Course Management
- `GET /api/v1/courses` - List all courses (cached)
- `POST /api/v1/courses` - Create new course (Admin/Teacher)
- `POST /api/v1/courses/{course}/enroll` - Enroll in course (Student)

#### Assignment Management
- `POST /api/v1/courses/{course}/assignments` - Create assignment (Course Owner)
- `GET /api/v1/assignments/{assignment}/submissions` - View submissions (Teacher/Admin)

#### Submission & Grading
- `POST /api/v1/assignments/{assignment}/submissions` - Submit assignment (Enrolled Student)
- `POST /api/v1/submissions/{submission}/grade` - Grade submission (Teacher/Admin)

### Role-Based Access Control (RBAC)

#### Admin Role
- ✅ Create courses for any teacher
- ✅ Create assignments for any course
- ✅ Grade any submission
- ✅ View all system data

#### Teacher Role
- ✅ Create and manage own courses
- ✅ Create and manage course assignments
- ✅ Grade student submissions
- ✅ View enrolled students

#### Teaching Assistant Role
- ✅ Grade student submissions (when assigned)
- ✅ View course content

#### Student Role
- ✅ Browse available courses
- ✅ Enroll in courses
- ✅ Submit assignments
- ✅ View own grades and feedback

## 🚀 Quick Start

### Prerequisites
- Docker & Docker Compose
- PHP 8.4+
- MySQL 8.0+
- Redis 6.0+
- Composer

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd educational-platform-api
   ```

2. **Copy environment configuration**
   ```bash
   cp .env.example .env
   ```

3. **Start with Docker (Recommended)**
   ```bash
   ./vendor/bin/sail up -d
   ```

4. **Install dependencies**
   ```bash
   ./vendor/bin/sail composer install
   ./vendor/bin/sail npm install
   ```

5. **Run database migrations**
   ```bash
   ./vendor/bin/sail artisan migrate
   ```

6. **Seed roles and permissions**
   ```bash
   ./vendor/bin/sail artisan db:seed --class=RoleAndPermissionSeeder
   ```

7. **Generate application key**
   ```bash
   ./vendor/bin/sail artisan key:generate
   ```

### Local Development

For local development without Docker:

1. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Environment setup**
   ```bash
   cp .env.example .env
   # Configure your database credentials
   ```

3. **Run migrations**
   ```bash
   php artisan migrate
   ```

4. **Seed database**
   ```bash
   php artisan db:seed
   php artisan db:seed --class=RoleAndPermissionSeeder
   ```

## 📊 Database Schema

### Users Table
```sql
- id (Primary Key)
- name
- email (Unique)
- password (Hashed)
- email_verified_at
- created_at, updated_at
```

### Courses Table
```sql
- id (Primary Key)
- title
- description
- teacher_id (Foreign Key to users)
- created_at, updated_at
```

### Assignments Table
```sql
- id (Primary Key)
- title
- description
- due_date
- max_score
- course_id (Foreign Key to courses)
- created_at, updated_at
```

### Submissions Table
```sql
- id (Primary Key)
- content
- assignment_id (Foreign Key to assignments)
- student_id (Foreign Key to users)
- created_at, updated_at
```

### Grades Table
```sql
- id (Primary Key)
- score
- feedback
- submission_id (Foreign Key to submissions)
- graded_by (Foreign Key to users)
- created_at, updated_at
```

## 🧪 Testing

### Running Tests
```bash
# Run all tests
./vendor/bin/sail artisan test

# Run specific test suites
./vendor/bin/sail artisan test tests/Unit/
./vendor/bin/sail artisan test tests/Feature/

# Run specific tests
./vendor/bin/sail artisan test --filter test_user_can_be_created
```

### Test Coverage

- **Unit Tests:** Model relationships and business logic
- **Feature Tests:** Complete API endpoints and workflows (92 passing tests)
- **Authorization Tests:** Role-based access control with comprehensive security coverage
- **Performance Tests:** Caching and rate limiting with user isolation
- **Edge Case Tests:** Non-existent resource handling and error scenarios
- **Security Tests:** Authentication bypass prevention and token validation
- **Rate Limiting Tests:** Independent user throttling and shared environment protection

## 🔧 Configuration

### Environment Variables
```env
APP_NAME="Educational Platform API"
APP_ENV=local
APP_KEY=base64:....
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=educational_platform
DB_USERNAME=root
DB_PASSWORD=

CACHE_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Rate Limiting
- **Login Endpoint:** 5 attempts per minute per user (IP + email combination)
- **General API:** 60 requests per minute per IP
- **User Isolation:** Independent rate limiting for different users in shared environments
- **Configurable limits:** Named rate limiters for different endpoints
- **Enhanced Protection:** User-specific throttling prevents shared IP interference

### Caching Configuration
- **Course List:** Cached for 1 hour with Redis
- **Flexible Pagination:** Support for per_page parameter in course listings
- **Cache Invalidation:** Automatically clears when courses are created/updated
- **Performance Optimization:** Intelligent cache key management for pagination

## 📈 API Documentation

### 🚀 Quick Start for Frontend Developers

#### Base URL
```
Development: http://localhost:8000/api/v1
Production:  https://your-domain.com/api/v1
```

#### Authentication Flow
All API endpoints (except registration and login) require a valid Bearer token in the Authorization header:

```javascript
// After successful login, store and use the token
const token = localStorage.getItem('auth_token');

// Include in all subsequent API calls
const headers = {
  'Authorization': `Bearer ${token}`,
  'Content-Type': 'application/json',
  'Accept': 'application/json'
};
```

---

## 🔐 Authentication Endpoints

### User Registration
**POST** `/register`

Register a new user account. No authentication required.

```javascript
// Request
POST /api/v1/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

```javascript
// Response (201 Created)
{
  "message": "User registered successfully",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2024-01-01T12:00:00.000000Z"
  }
}
```

### User Login
**POST** `/login`

Authenticate and receive an API token. Rate limited to 5 attempts per minute per IP.

```javascript
// Request
POST /api/v1/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

```javascript
// Response (200 OK)
{
  "message": "Login successful",
  "token": "1|abcdef1234567890...",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "roles": ["student"]
  }
}
```

### Logout
**POST** `/logout`

Revoke the current API token.

```javascript
// Request
POST /api/v1/logout
Authorization: Bearer YOUR_TOKEN

// Response (200 OK)
{
  "message": "Logged out successfully"
}
```

---

## 📚 Course Management Endpoints

### Get All Courses
**GET** `/courses`

Retrieve a paginated list of all available courses. Results are cached for 1 hour.

```javascript
// Request
GET /api/v1/courses?page=1&per_page=10
Authorization: Bearer YOUR_TOKEN

// Response (200 OK)
{
  "data": [
    {
      "id": 1,
      "title": "Laravel Development",
      "description": "Learn modern Laravel development",
      "teacher": {
        "id": 2,
        "name": "Jane Smith"
      },
      "created_at": "2024-01-01T12:00:00.000000Z",
      "enrolled_count": 15
    }
  ],
  "current_page": 1,
  "per_page": 10,
  "total": 25,
  "last_page": 3
}
```

### Create Course
**POST** `/courses`

Create a new course. Requires **teacher** or **admin** role.

```javascript
// Request
POST /api/v1/courses
Authorization: Bearer TEACHER_TOKEN
Content-Type: application/json

{
  "title": "Advanced React Development",
  "description": "Master React hooks, context, and performance optimization"
}
```

```javascript
// Response (201 Created)
{
  "id": 3,
  "title": "Advanced React Development",
  "description": "Master React hooks, context, and performance optimization",
  "teacher_id": 2,
  "created_at": "2024-01-01T12:00:00.000000Z",
  "updated_at": "2024-01-01T12:00:00.000000Z"
}
```

### Enroll in Course
**POST** `/courses/{course}/enroll`

Enroll the authenticated user in a course. Requires **student** role.

```javascript
// Request
POST /api/v1/courses/3/enroll
Authorization: Bearer STUDENT_TOKEN

// Response (200 OK)
{
  "message": "Successfully enrolled in the course",
  "course": {
    "id": 3,
    "title": "Advanced React Development"
  }
}
```

---

## 📝 Assignment Management Endpoints

### Create Assignment
**POST** `/courses/{course}/assignments`

Create a new assignment for a course. Requires course ownership or **admin** role.

```javascript
// Request
POST /api/v1/courses/3/assignments
Authorization: Bearer TEACHER_TOKEN
Content-Type: application/json

{
  "title": "React Hooks Project",
  "description": "Build a todo app using useState and useEffect",
  "due_date": "2024-02-15T23:59:59",
  "max_score": 100
}
```

```javascript
// Response (201 Created)
{
  "id": 5,
  "title": "React Hooks Project",
  "description": "Build a todo app using useState and useEffect",
  "due_date": "2024-02-15T23:59:59",
  "max_score": 100,
  "course_id": 3,
  "created_at": "2024-01-01T12:00:00.000000Z"
}
```

### View Assignment Submissions
**GET** `/assignments/{assignment}/submissions`

View all submissions for an assignment. Requires course ownership or **admin** role.

```javascript
// Request
GET /api/v1/assignments/5/submissions
Authorization: Bearer TEACHER_TOKEN

// Response (200 OK)
{
  "data": [
    {
      "id": 12,
      "content": "Here is my React hooks implementation...",
      "student": {
        "id": 7,
        "name": "Alice Johnson"
      },
      "assignment_id": 5,
      "created_at": "2024-01-10T14:30:00.000000Z",
      "grade": {
        "score": 85,
        "feedback": "Good implementation of useState!"
      }
    }
  ]
}
```

---

## 📤 Submission & Grading Endpoints

### Submit Assignment
**POST** `/assignments/{assignment}/submissions`

Submit work for an assignment. Requires enrollment in the course.

```javascript
// Request
POST /api/v1/assignments/5/submissions
Authorization: Bearer STUDENT_TOKEN
Content-Type: application/json

{
  "content": "Here is my completed React hooks project implementation..."
}
```

```javascript
// Response (201 Created)
{
  "id": 13,
  "content": "Here is my completed React hooks project implementation...",
  "assignment_id": 5,
  "student_id": 7,
  "created_at": "2024-01-12T16:45:00.000000Z",
  "updated_at": "2024-01-12T16:45:00.000000Z"
}
```

### Grade Submission
**POST** `/submissions/{submission}/grade`

Grade a student's submission. Requires course ownership or **admin** role.

```javascript
// Request
POST /api/v1/submissions/13/grade
Authorization: Bearer TEACHER_TOKEN
Content-Type: application/json

{
  "score": 92,
  "feedback": "Excellent work! Your useEffect cleanup is perfect."
}
```

```javascript
// Response (201 Created)
{
  "id": 8,
  "score": 92,
  "feedback": "Excellent work! Your useEffect cleanup is perfect.",
  "submission_id": 13,
  "graded_by": 2,
  "created_at": "2024-01-13T09:15:00.000000Z"
}
```

---

## 🚨 Error Handling

### Common Error Responses

#### Authentication Errors (401)
```javascript
{
  "message": "Unauthenticated.",
  "status": 401
}
```

#### Authorization Errors (403)
```javascript
{
  "message": "This action is unauthorized.",
  "status": 403
}
```

#### Validation Errors (422)
```javascript
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  },
  "status": 422
}
```

#### Rate Limit Errors (429)
```javascript
{
  "message": "Too Many Attempts.",
  "status": 429,
  "retry_after": 60
}
```

#### Not Found Errors (404)
```javascript
{
  "message": "Course not found.",
  "status": 404
}
```

---

## 💻 JavaScript Integration Examples

### React/Axios Example

```javascript
// api.js - API service configuration
import axios from 'axios';

const API_BASE_URL = 'http://localhost:8000/api/v1';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Add auth token to requests
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Handle auth errors
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
      window.location.href = '/login';
    }
    return Promise.reject(error);
  }
);

export default api;
```

```javascript
// authService.js - Authentication methods
import api from './api';

export const authService = {
  async login(email, password) {
    const response = await api.post('/login', { email, password });
    localStorage.setItem('auth_token', response.data.token);
    return response.data;
  },

  async register(userData) {
    const response = await api.post('/register', userData);
    return response.data;
  },

  async logout() {
    const response = await api.post('/logout');
    localStorage.removeItem('auth_token');
    return response.data;
  },

  getToken() {
    return localStorage.getItem('auth_token');
  },

  isAuthenticated() {
    return !!this.getToken();
  }
};
```

```javascript
// courseService.js - Course management methods
import api from './api';

export const courseService = {
  async getCourses(page = 1) {
    const response = await api.get(`/courses?page=${page}`);
    return response.data;
  },

  async createCourse(courseData) {
    const response = await api.post('/courses', courseData);
    return response.data;
  },

  async enrollInCourse(courseId) {
    const response = await api.post(`/courses/${courseId}/enroll`);
    return response.data;
  }
};
```

### Vue.js Example

```javascript
// services/api.js
import axios from 'axios';

const apiClient = axios.create({
  baseURL: 'http://localhost:8000/api/v1',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

export default {
  setAuthToken(token) {
    apiClient.defaults.headers.common['Authorization'] = `Bearer ${token}`;
  },

  // Auth methods
  async login(credentials) {
    const response = await apiClient.post('/login', credentials);
    this.setAuthToken(response.data.token);
    return response.data;
  },

  async register(userData) {
    return await apiClient.post('/register', userData);
  },

  // Course methods
  async getCourses(page = 1) {
    return await apiClient.get(`/courses?page=${page}`);
  },

  async createCourse(courseData) {
    return await apiClient.post('/courses', courseData);
  }
};
```

---

## 🔄 Frontend Integration Checklist

### Before You Start
- [ ] Register your application in the `.env` file (`APP_URL`)
- [ ] Ensure CORS is properly configured for your frontend domain
- [ ] Set up error handling for 401, 403, 422, and 429 responses
- [ ] Implement token refresh logic if using long-lived sessions
- [ ] Test API calls in browser dev tools before integration

### Authentication Implementation
- [ ] Store tokens securely (localStorage, sessionStorage, or HttpOnly cookies)
- [ ] Implement automatic logout on 401 responses
- [ ] Include tokens in all API requests
- [ ] Handle login rate limiting gracefully
- [ ] Implement proper error messaging for users

### Data Handling
- [ ] Implement proper loading states for API calls
- [ ] Handle pagination for course listings
- [ ] Cache course data to reduce API calls (respect server-side caching)
- [ ] Implement optimistic updates where appropriate
- [ ] Handle network errors and retry logic

### Security Considerations
- [ ] Never store passwords in frontend storage
- [ ] Validate user input before sending to API
- [ ] Implement proper error message display (don't expose sensitive info)
- [ ] Use HTTPS in production
- [ ] Consider implementing CSRF protection for additional security

---

## 🛠️ Testing Your Integration

### Test Endpoints with cURL

```bash
# 1. Register a new user
curl -X POST http://localhost:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test Student",
    "email": "student@test.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'

# 2. Login to get token
TOKEN=$(curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email": "student@test.com", "password": "password123"}' \
  | jq -r '.token')

# 3. Get courses
curl -X GET http://localhost:8000/api/v1/courses \
  -H "Authorization: Bearer $TOKEN"

# 4. Enroll in course
curl -X POST http://localhost:8000/api/v1/courses/1/enroll \
  -H "Authorization: Bearer $TOKEN"
```

### Browser DevTools Testing
```javascript
// Test authentication in browser console
fetch('http://localhost:8000/api/v1/login', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    email: 'student@test.com',
    password: 'password123'
  })
})
.then(response => response.json())
.then(data => console.log(data));
```

## 🔒 Security Features

### Authentication
- JWT tokens via Laravel Sanctum with secure token validation
- Secure password hashing and session management
- Invalid token protection and comprehensive authentication checks
- Email verification support

### Authorization
- Role-based access control (RBAC) with comprehensive permission system
- Permission gates and policy-based authorization
- Resource ownership validation with explicit access controls
- API endpoint protection against unauthorized access
- Authorization bypass prevention with manual resource resolution

### Rate Limiting
- Login brute force protection with user-specific throttling
- General API throttling with named rate limiters
- IP + email combination for enhanced user isolation
- Configurable thresholds and time windows for different endpoints
- Advanced protection against credential stuffing and shared IP attacks
- Independent rate limiting for different users in shared environments

### Data Validation & Security
- Comprehensive request validation with custom rules
- Input sanitization and SQL injection prevention
- XSS protection and secure data handling
- Proper HTTP status codes for different error scenarios
- Edge case handling for non-existent resources

## 🐳 Deployment

### Docker Deployment
```bash
# Build for production
docker-compose -f docker-compose.prod.yml build

# Deploy containers
docker-compose -f docker-compose.prod.yml up -d
```

### Environment Setup
- **Development:** `.env.local`
- **Staging:** `.env.staging`
- **Production:** `.env.production`

### Performance Optimization
- Redis caching enabled
- Database query optimization
- Eager loading relationships
- API response compression

## 🤝 Contributing

We welcome contributions! Please follow these steps:

1. **Fork the repository**
2. **Create a feature branch** (`git checkout -b feature/amazing-feature`)
3. **Write your tests** (TDD approach preferred)
4. **Ensure all tests pass** (`./vendor/bin/sail artisan test`)
5. **Commit your changes** (`git commit -m 'Add amazing feature'`)
6. **Push to the branch** (`git push origin feature/amazing-feature`)
7. **Open a Pull Request**

### Development Guidelines
- Follow PSR-12 coding standards
- Write comprehensive tests
- Document new features
- Ensure backward compatibility

## 📝 License

This project is licensed under the AGBL licence.

## 📞 Support

For support and questions:

- **Documentation:** Check this README and inline code comments
- **Issues:** Use GitHub Issues for bug reports and feature requests
- **Discussions:** Use GitHub Discussions for general questions

## 🚀 Roadmap

### Phase 1: Core Features ✅
- [x] User authentication and authorization
- [x] Course management system
- [x] Assignment creation and management
- [x] Student enrollment system
- [x] Submission and grading workflow

### Phase 2: Enhanced Features (Future)
- [ ] File upload for assignments
- [ ] Email notifications
- [ ] Advanced reporting
- [ ] Discussion forums
- [ ] Calendar integration

### Phase 3: Advanced Features (Future)
- [ ] Video conferencing integration
- [ ] Real-time collaboration
- [ ] Advanced analytics
- [ ] Mobile app API
- [ ] Third-party integrations

---

**Built with ❤️ using Laravel 12, Docker, and Test-Driven Development methodology.**