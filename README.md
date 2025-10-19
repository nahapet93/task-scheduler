# Task Scheduling & Notification Platform

A lightweight internal task scheduling tool where managers can create and assign tasks, set deadlines and statuses, and track user availability with strict no-overlap enforcement.

## Features

### Backend (Laravel 12 + MySQL)
- RESTful API with Laravel Sanctum authentication
- Task management (CRUD operations)
- User availability tracking with no-overlap validation
- Background jobs for async processing (user availability updates, notifications)
- Comprehensive filtering and search capabilities
- Database indexes for optimal performance

### Frontend (Vue 3 + TypeScript + Vuetify 3)
- Responsive admin dashboard interface
- Task board view with filtering and searching
- Task assignment modal with validation
- User availability display
- Authentication pages (login/register)

## Technical Stack

- **Backend**: PHP 8.4, Laravel 12, Laravel Sanctum
- **Frontend**: Vue 3, TypeScript, Vuetify 3, Pinia, Vue Router, Vite
- **Database**: MySQL 8.0
- **Cache/Queue**: Redis
- **Testing**: Pest v4 (with browser testing support)
- **Code Quality**: Laravel Pint, Larastan, Rector
- **Containerization**: Docker & Docker Compose

## Prerequisites

- Docker & Docker Compose (recommended)
- OR: PHP 8.4+, Composer, Node.js 18+, MySQL 8.0+

## Setup Instructions

### Option 1: Using Docker (Recommended)

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd task-scheduler
   ```

2. **Copy environment file**
   ```bash
   cp .env.example .env
   ```

3. **Build and start Docker containers**
   ```bash
   docker-compose up -d --build
   ```

4. **Generate application key**
   ```bash
   docker-compose exec app php artisan key:generate
   ```

5. **Run migrations and seeders**
   ```bash
   docker-compose exec app php artisan migrate:fresh --seed
   ```

6. **Access the application**
   - API: http://localhost:8000/api
   - Frontend: http://localhost:8000

### Option 2: Manual Setup

1. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure database**
   Update `.env` with your MySQL credentials:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_scheduler
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

4. **Run migrations and seeders**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Build frontend assets**
   ```bash
   npm run build
   ```

6. **Start queue worker (separate terminal)**
   ```bash
   php artisan queue:work
   ```

7. **Start development server**
   ```bash
   php artisan serve
   ```

## Default Credentials

After running the seeders, you can use these credentials:

### Admin Account
- **Email**: admin@example.com
- **Password**: Pa$w0rd
- **Role**: Admin (can create/assign/delete tasks)

### Test User
- **Email**: test@example.com
- **Password**: Pa$w0rd
- **Role**: Regular User (can view assigned tasks)

### Additional Users
- 20 additional regular users are seeded with the same password: `Pa$w0rd`

## API Endpoints

### Authentication
- `POST /api/register` - Register new user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user (requires auth)
- `GET /api/me` - Get authenticated user (requires auth)

### Tasks
- `GET /api/tasks` - List all tasks with filtering/searching (requires auth)
  - Query params: `status`, `assigned_to`, `due_date`, `search`, `sort_by`, `sort_order`, `per_page`
- `GET /api/tasks/{id}` - Get single task (requires auth)
- `POST /api/tasks` - Create task (admin only)
- `PUT/PATCH /api/tasks/{id}` - Update task (admin only)
- `DELETE /api/tasks/{id}` - Delete task (admin only)

### Users
- `GET /api/users` - List all regular users (requires auth)
- `GET /api/users/{id}` - Get user with tasks (requires auth)

## Task Status Values
- `pending` - Task not yet started
- `in_progress` - Task currently being worked on
- `completed` - Task finished
- `on_hold` - Task temporarily paused

## User Availability Rules

The system enforces strict no-overlap rules for task assignments:

1. A user cannot be assigned a task if they already have a task during the specified date range
2. Overlap detection includes:
   - Start date falls within existing task dates
   - End date falls within existing task dates
   - New task completely encompasses an existing task
   - Exact same-day tasks
3. When a task is reassigned or dates are changed, availability is validated again
4. User availability records are updated asynchronously via background jobs

## Testing

### Run all tests
```bash
php artisan test
```

### Run specific test file
```bash
php artisan test tests/Feature/Api/AuthTest.php
php artisan test tests/Feature/Api/TaskTest.php
```

### Run browser tests (Pest v4)
```bash
php artisan test tests/Browser/AuthenticationTest.php
php artisan test tests/Browser/TaskManagementTest.php
```

### Run with filter
```bash
php artisan test --filter="can create a task"
```

### Browser Testing Features
The application includes Pest v4 browser tests that:
- Test authentication flows (login, register, logout)
- Test task management operations (create, edit, delete, filter, search)
- Verify JavaScript errors are not present
- Test user role-based permissions
- Validate form submissions and error handling

## Code Quality

### Format code with Pint
```bash
vendor/bin/pint
```

### Check types with Larastan
```bash
vendor/bin/phpstan analyse
```

## Background Jobs

The application uses queued jobs for:

1. **UpdateUserAvailability** - Updates user_availability table when tasks are created/modified
2. **NotifyTaskAssignment** - Sends notifications when users are assigned tasks

To process jobs:
```bash
php artisan queue:work
```

Or run with Docker:
```bash
docker-compose up queue
```

## Database Schema

### Tables
- `users` - User accounts (admins and regular users)
- `tasks` - Task information
- `user_availability` - Tracks user availability based on task assignments
- `personal_access_tokens` - Sanctum authentication tokens
- `jobs` - Queue jobs table
- `cache` - Application cache
- `sessions` - User sessions

### Key Indexes
- `tasks.status` - Fast filtering by status
- `tasks.assigned_to` - Fast user task lookups
- `tasks.(start_date, end_date)` - Fast date range queries
- Full-text index on `tasks.(title, description)` - Fast text searching
- `user_availability.(user_id, start_date, end_date)` - Fast overlap detection

## Development Notes

### Trade-offs and Assumptions

1. **Frontend Simplification**: The Vue frontend structure is set up but simplified. A production app would include:
   - More comprehensive UI components
   - Better error handling and loading states
   - Real-time updates via WebSockets
   - Advanced filtering UI
   - Calendar view for tasks

2. **Notification System**: Currently simulated via logs. Production would use:
   - Email notifications (Laravel Mail)
   - Push notifications (Firebase/Pusher)
   - In-app notification system
   - WebSocket real-time alerts

3. **User Roles**: Simplified to boolean `is_admin`. Production might use:
   - Laravel Policies for fine-grained permissions
   - Role-based access control package
   - Team/department hierarchies

4. **Date Overlap Logic**: Current implementation is straightforward. Edge cases to consider:
   - Timezone handling for distributed teams
   - Partial day assignments
   - Working hours vs calendar days

5. **Search**: Uses LIKE queries. Production improvements:
   - Laravel Scout with Algolia/Meilisearch
   - Elasticsearch for advanced search
   - Fuzzy matching and typo tolerance

## Future Enhancements

- Email/push notifications via Laravel Mail and Broadcasting
- WebSocket integration for real-time updates
- Calendar view for tasks and availability
- Task comments and attachments
- Task dependencies and subtasks
- Team and department management
- Advanced reporting and analytics
- Export functionality (CSV, PDF)
- Mobile app (React Native/Flutter)
- Integration with external calendars (Google Calendar, Outlook)

## Troubleshooting

### Database Connection Issues
- Ensure MySQL is running
- Check database credentials in `.env`
- Verify database exists: `CREATE DATABASE task_scheduler;`

### Queue Not Processing
- Ensure queue worker is running: `php artisan queue:work`
- Check `QUEUE_CONNECTION` in `.env` is set to `database` or `redis`
- Check `jobs` table for failed jobs: `php artisan queue:failed`

### Frontend Not Loading
- Run `npm run build` to compile assets
- For development, run `npm run dev` for hot module reloading
- Check Vite is configured correctly in `vite.config.js`
- Clear browser cache
- Ensure `resources/views/app.blade.php` exists

### Frontend Development Workflow
For active development with hot reloading:
```bash
npm run dev
```

For production build:
```bash
npm run build
```

The frontend is a Vue 3 SPA with the following structure:
- `resources/js/api/` - API client and request handlers
- `resources/js/stores/` - Pinia state management stores
- `resources/js/views/` - Vue page components
- `resources/js/components/` - Reusable Vue components
- `resources/js/types/` - TypeScript type definitions
- `resources/js/router/` - Vue Router configuration

### Docker Issues
- Ensure ports 8000, 3307, 6380 are not in use
- Rebuild containers: `docker-compose down && docker-compose up -d --build`
- Check logs: `docker-compose logs app`

## License

This project is proprietary software for internal use.

## Support

For questions or issues, please contact the development team.
