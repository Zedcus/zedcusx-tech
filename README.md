# ZedcusX Tech Platform

A comprehensive PHP-based educational and technical services platform designed to empower students and developers with free courses, resources, expert services, and community engagement.

## Overview

ZedcusX Tech is a modern web application that serves as a centralized hub for:
- **Free Technical Courses** - Learn programming, Linux, security, and more
- **Academic Resources** - Access past papers, cheatsheets, and study materials
- **Technical Services** - Professional tech services marketplace
- **Tech Blog** - Stay updated with latest tech news and tutorials
- **Admin Management** - Comprehensive content management system

## Project Structure

```
zedcusxtech/
├── public/                 # Public-facing website
│   ├── index.php          # Homepage
│   ├── blog.php           # Blog listing page
│   ├── learning.php       # Courses page
│   ├── resources.php      # Resources page
│   ├── services.php       # Services page
│   ├── tools.php          # Tools page
│   ├── single_post.php    # Individual blog post
│   ├── css/
│   │   └── style.css      # Main stylesheet
│   ├── js/
│   │   └── main.js        # Client-side JavaScript
│   ├── includes/
│   │   ├── header.php     # Page header template
│   │   └── footer.php     # Page footer template
│   ├── downloads/         # File download directory
│   └── robots.txt         # SEO robots file
│
├── admin/                 # Admin panel (password protected)
│   ├── index.php          # Admin dashboard
│   ├── config.php         # Admin configuration
│   ├── login.php          # Admin login
│   ├── logout.php         # Admin logout
│   ├── header.php         # Admin header template
│   ├── footer.php         # Admin footer template
│   ├── manage_courses.php # Manage courses
│   ├── manage_resources.php # Manage resources
│   ├── manage_posts.php   # Manage blog posts
│   ├── manage_services.php # Manage services
│   ├── manage_comments.php # Moderate comments
│   ├── manage_admins.php  # Manage admin users
│   ├── upload_course.php  # Add/edit courses
│   ├── upload_resource.php # Add/edit resources
│   ├── upload_post.php    # Add/edit blog posts
│   ├── edit_*.php         # Individual item editors
│   ├── payment_gateway.php # Payment processing
│   ├── requests.php       # Service requests
│   ├── css/
│   │   └── admin.css      # Admin styles
│   └── js/
│       └── admin.js       # Admin scripts
│
├── app/                   # Application logic
│   ├── models/            # Data models
│   │   ├── Course.php     # Course model
│   │   ├── Post.php       # Blog post model
│   │   ├── Resource.php   # Resource model
│   │   ├── Service.php    # Service model
│   │   ├── Tool.php       # Tool model
│   │   └── Category.php   # Category model
│   └── helpers/           # Helper functions
│       ├── auth.php       # Authentication
│       ├── security.php   # Security functions (XSS protection, etc.)
│       └── analytics.php  # Site analytics
│
├── config/                # Configuration files
│   ├── config.php         # Main configuration & database setup
│   └── schema.sql         # Database schema
│
├── scripts/               # Utility scripts
│   ├── install_schema.php # Initialize database
│   ├── create_admin.php   # Create admin user
│   └── reset_db.php       # Reset database
│
├── storage/               # Runtime storage
│   └── ratelimit_*.json   # Rate limiting data
│
└── README.md             # This file
```

## Features

### Public Features
- **Homepage** with featured content
- **Courses page** - Browse and filter free technical courses
- **Resources page** - Download study materials and cheatsheets
- **Services page** - Browse professional tech services
- **Blog** - Read tech articles and tutorials
- **Single post view** - Detailed blog posts with comments
- **Tools page** - Access useful development tools
- **Responsive design** - Mobile-friendly interface
- **SEO optimized** - Proper meta tags and sitemaps

### Admin Features
- **Dashboard** - Overview of key metrics (courses, resources, services, etc.)
- **Content Management**
  - Create, read, update, delete courses
  - Manage resources and downloads
  - Publish and manage blog posts
  - Configure services and pricing
- **User Management** - Manage admin accounts
- **Comment Moderation** - Approve/reject comments
- **Service Requests** - Track and manage service requests
- **Analytics** - View visitor statistics and popular content
- **Payment Gateway** - Integration for service payments

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB with PDO
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Security**: PDO prepared statements, input sanitization, XSS protection
- **Analytics**: Visitor tracking and logging

## Database Schema

### Tables
- **courses** - Course content
- **resources** - Downloadable resources
- **services** - Service offerings
- **posts** - Blog articles
- **comments** - Post comments
- **categories** - Content categorization
- **service_requests** - Service inquiry forms
- **visitors** - Analytics data

## Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL or MariaDB
- Web server (Apache/Nginx)

### Steps

1. **Clone/Copy project** to your web root
   ```bash
   cp -r zedcusxtech /var/www/html/
   ```

2. **Configure database** - Update `/config/config.php`:
   ```php
   define('DB_HOST', 'your_host');
   define('DB_NAME', 'your_database');
   define('DB_USER', 'your_user');
   define('DB_PASS', 'your_password');
   ```

3. **Initialize database** - Run the schema:
   ```bash
   php /var/www/html/zedcusxtech/scripts/install_schema.php
   ```

4. **Create admin user**:
   ```bash
   php /var/www/html/zedcusxtech/scripts/create_admin.php
   ```

5. **Set permissions**:
   ```bash
   chmod -R 755 /var/www/html/zedcusxtech/
   chmod -R 777 /var/www/html/zedcusxtech/public/downloads/
   chmod -R 777 /var/www/html/zedcusxtech/storage/
   ```

6. **Access the platform**:
   - Public: `http://yourdomain.com`
   - Admin: `http://yourdomain.com/admin/`

## Configuration

### Main Config (`config/config.php`)
- Database credentials
- PDO connection setup
- Fallback to sample data if DB unavailable

### Models
Each model provides:
- `::all()` - Fetch all records with optional filters
- `::find($id)` - Get single record
- `::create($data)` - Add new record
- `::update($id, $data)` - Update record
- `::delete($id)` - Remove record

## Security Features

- **XSS Protection** - Input sanitization and output escaping
- **SQL Injection Prevention** - PDO prepared statements
- **Password Security** - Hashed credentials
- **Rate Limiting** - Prevent abuse (tracked in storage/)
- **Admin Authentication** - Session-based access control
- **Visitor Logging** - Track access for analytics

## File Uploads

Supported upload types:
- **Courses**: YouTube links
- **Resources**: PDF, DOC, DOCX files
- **Posts**: Images (JPG, PNG, GIF)
- **Services**: Icon classes (Font Awesome)

Upload directory: `/public/downloads/`

## API Models

### Course Model
```php
Course::all()           // Get all courses
Course::find($id)       // Get course by ID
Course::create($data)   // Create new course
Course::update($id, $data) // Update course
```

### Post Model
```php
Post::all(['status' => 'published', 'limit' => 10])
Post::find($id)
Post::create($data)
Post::addComment($post_id, $data)
Post::getComments($post_id)
```

### Resource Model
```php
Resource::all()
Resource::find($id)
Resource::create($data)
Resource::incrementDownloads($id)
```

### Service Model
```php
Service::all()
Service::find($id)
Service::create($data)
Service::getSubservices($id)
```

## Utilities

### Helper Functions

**Security (`app/helpers/security.php`)**
- `sanitize_input($data)` - XSS protection
- `validate_input($data, $rules)` - Input validation

**Auth (`app/helpers/auth.php`)**
- `is_admin_logged_in()` - Check admin session
- `login_admin($username, $password)` - Authenticate
- `logout_admin()` - End session

**Analytics (`app/helpers/analytics.php`)**
- `log_visitor($path, $ip, $user_agent)` - Track visits
- `get_visit_summary($days)` - Get analytics

## Usage Examples

### Display Courses
```php
<?php
require 'config/config.php';
require 'app/models/Course.php';

$courses = Course::all();
foreach ($courses as $course) {
    echo $course['title'];
}
?>
```

### Add Blog Comment
```php
$comment = [
    'author' => 'John Doe',
    'email' => 'john@example.com',
    'content' => 'Great post!',
    'status' => 'pending'
];
Post::addComment($post_id, $comment);
```

### Create Resource
```php
$resource = [
    'title' => 'Python Cheatsheet',
    'description' => 'Quick reference guide',
    'file_path' => 'downloads/python_cheatsheet.pdf',
    'category_id' => 2
];
Resource::create($resource);
```

## Admin Panel Features

- **Dashboard Statistics**
  - Total courses, resources, services
  - Recent service requests
  - Popular blog posts
  - Visitor analytics

- **Content Publishing Workflow**
  - Draft → Review → Publish
  - Status tracking
  - Creator attribution

- **Moderation Tools**
  - Comment approval system
  - Content filtering
  - User reporting

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Database connection fails | Check credentials in `config/config.php`, verify MySQL is running |
| Admin login not working | Check session_start() in admin pages, verify admin user exists |
| Uploads failing | Check permissions on `/public/downloads/` directory |
| Analytics not tracking | Verify `/storage/` directory is writable |
| CSS/JS not loading | Check file paths are relative to domain root |

## Performance Optimization

- Database queries use indexes on common fields
- Limit queries (e.g., `limit: 10`) for pagination
- Static assets cached in browser
- Rate limiting prevents abuse

## Future Enhancements

- [ ] User registration system
- [ ] Student progress tracking
- [ ] Certificate generation
- [ ] Payment integration
- [ ] Email notifications
- [ ] Advanced search/filtering
- [ ] API endpoints for mobile apps
- [ ] Dark mode theme

## Support & Contribution

For issues, questions, or contributions:
1. Check existing documentation
2. Review error logs
3. Consult admin dashboard analytics
4. Contact platform administrator

## License

This project is proprietary to ZedcusX Tech.

## Version

**Current Version**: 1.0  
**Last Updated**: June 2026

---

**ZedcusX Tech** - Empowering Student Innovation
