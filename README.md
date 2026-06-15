# Ministry Hub - Community Website

A beautiful, responsive website for ministry communities with live streaming, posts, comments, and admin controls.

## Features

✨ **Key Features:**
- **Dual User Roles:** Admin and User accounts
- **Live Streaming:** Support for live streams on all ministry sections
- **Ministry Sections:** Home, Personal Ministries, AMM, AYM, Woman Ministries
- **Post Management:** Create, edit, and delete posts (Admin only)
- **Approval System:** Admin must approve posts before they go live
- **Comments Section:** Users can comment on posts
- **Like/Dislike:** React to posts with likes and dislikes
- **Responsive Design:** Beautiful UI with smooth animations
- **Mobile Optimized:** Works perfectly on all devices
- **SQL Database:** Secure backend with proper data management

## Requirements

- PHP 7.2 or higher
- MySQL 5.7 or higher
- A web server (Apache, Nginx, etc.)
- Modern web browser

## Installation

### Step 1: Database Setup

1. Open your MySQL client (phpMyAdmin or command line)
2. Create a new database:
   ```sql
   CREATE DATABASE ministry_website;
   USE ministry_website;
   ```

3. Import the database schema from `database.sql`:
   - Using phpMyAdmin: Import the file
   - Using command line: `mysql -u root -p ministry_website < database.sql`

### Step 2: Configuration

1. Edit `includes/config.php` and update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');      // Your MySQL username
   define('DB_PASS', '');          // Your MySQL password
   define('DB_NAME', 'ministry_website');
   ```

2. Update `BASE_URL` if not using localhost:
   ```php
   define('BASE_URL', 'http://localhost/website/');
   ```

### Step 3: File Permissions

Make sure the `uploads` folder has write permissions:
```bash
chmod 755 uploads/
```

### Step 4: Access the Website

1. Place the website folder in your web server root (htdocs for Apache)
2. Navigate to: `http://localhost/website/login.php`
3. Create an account or use admin account

## Default Admin Account

To create an admin account, run this SQL query after importing the schema:

```sql
INSERT INTO users (username, email, password, role) 
VALUES ('admin', 'admin@example.com', '$2y$10$hash_here', 'admin');
```

Or create a user first, then update their role:
```sql
UPDATE users SET role = 'admin' WHERE username = 'admin';
```

## File Structure

```
website/
├── index.php                 # Main dashboard
├── login.php                 # Authentication
├── logout.php                # Logout handler
├── profile.php               # User profile
├── create-post.php           # Create posts (Admin)
├── edit-post.php             # Edit posts (Admin)
├── delete-post.php           # Delete posts (Admin)
├── post-detail.php           # View post with comments
├── database.sql              # Database schema
├── includes/
│   └── config.php            # Configuration & helpers
├── api/
│   └── reaction.php          # Like/Dislike API
├── admin/
│   └── dashboard.php         # Admin control panel
├── css/
│   └── style.css             # Main stylesheet
├── js/
│   └── script.js             # JavaScript utilities
└── uploads/                  # Image storage (auto-created)
```

## Usage Guide

### For Users

1. **Register/Login:** Create account on login page
2. **Browse Posts:** View posts on different ministry sections
3. **Like/Dislike:** Click like or dislike buttons on posts
4. **Comment:** Add comments on post detail pages
5. **View Profile:** See your posts and activity

### For Admins

1. **Create Posts:** Click "Create Post" button
2. **Select Section:** Choose which ministry section
3. **Add Content:** Write title and description
4. **Upload Image:** Add optional featured image
5. **Approve/Reject:** Review pending posts in admin panel
6. **Manage Users:** View and manage user accounts
7. **Monitor Posts:** View all posts across the platform

### Live Streaming

1. Admin creates a post with "Live Stream" checkbox
2. System marks post as requiring approval
3. Once approved, users can see live indicator
4. Users click to join the live stream

## Customization

### Colors
Edit the CSS variables in `css/style.css`:
```css
:root {
    --primary: #667eea;
    --secondary: #764ba2;
    --accent: #f093fb;
    /* ... more colors ... */
}
```

### Ministry Sections
To add more sections, edit `index.php` nav-menu and valid_sections array.

### Custom Email
For email notifications (optional), add to `includes/config.php`:
```php
define('ADMIN_EMAIL', 'admin@yoursite.com');
```

## Security Features

✅ **Built-in Security:**
- Password hashing with bcrypt
- SQL injection prevention with prepared statements
- XSS protection with htmlspecialchars()
- CSRF protection ready for enhancement
- Session-based authentication
- Role-based access control (RBAC)

## Troubleshooting

### "Connection failed" error
- Check database credentials in `includes/config.php`
- Ensure MySQL is running
- Verify database name is correct

### "Upload failed" error
- Check `uploads` folder permissions
- Ensure file size is under 5MB
- Verify image format is supported (JPEG, PNG, GIF, WebP)

### "Post not appearing" error
- Check if admin approval is pending
- Verify post status is "approved" in database
- Check if user role is correct

## API Endpoints

### Reactions API
**POST** `/api/reaction.php`
```json
{
    "post_id": 1,
    "reaction_type": "like" // or "dislike"
}
```

Response:
```json
{
    "success": true
}
```

## Database Schema

### Tables:
- `users` - User accounts
- `posts` - Blog posts
- `comments` - Post comments
- `reactions` - Likes/Dislikes
- `live_streams` - Live stream data

## Mobile Responsiveness

The website is fully responsive with breakpoints at:
- Desktop: 1024px+
- Tablet: 768px - 1023px
- Mobile: Below 768px

All animations and transitions work smoothly on mobile devices.

## Performance

The website includes:
- Smooth CSS animations
- Optimized database queries
- Image lazy loading ready
- Efficient form handling
- Minimal JavaScript dependencies

## Future Enhancements

Potential additions:
- Real-time notifications
- Direct messaging
- User search functionality
- Advanced live stream with video server
- Email notifications
- Social media sharing
- Analytics dashboard
- Two-factor authentication

## Support & Contact

For issues or questions:
1. Check the troubleshooting section
2. Review database structure
3. Check browser console for errors
4. Verify file permissions

## License

This website is provided as-is for ministry communities.

## Credits

Built with:
- PHP 7+
- MySQL 5.7+
- CSS3 with animations
- Vanilla JavaScript
- Responsive Design

---

**Version:** 1.0.0  
**Last Updated:** 2024  
**Status:** Production Ready ✓
