# 🚀 Ministry Hub - Quick Start Guide

## 5-Minute Setup

### Step 1: Database Setup (1 minute)

1. Open phpMyAdmin (or MySQL command line)
2. Create new database:
   ```
   CREATE DATABASE ministry_website;
   ```
3. Import `database.sql` file from the website folder

### Step 2: Configure Website (1 minute)

1. Open `includes/config.php`
2. Update these lines with your database info:
   ```php
   define('DB_HOST', 'localhost');     // Usually localhost
   define('DB_USER', 'root');          // Your MySQL username
   define('DB_PASS', '');              // Your MySQL password
   define('DB_NAME', 'ministry_website');
   ```

### Step 3: Set Permissions (1 minute)

Make uploads folder writable:
```bash
# On Linux/Mac
chmod 755 uploads/

# On Windows - right-click folder → Properties → Security → Edit
```

### Step 4: Create Admin Account (2 minutes)

1. Go to: `http://localhost/website/setup.php`
2. Fill in admin details:
   - Username: (e.g., "admin")
   - Email: (e.g., "admin@ministry.com")
   - Password: (strong password)
3. Click "Create Admin Account"
4. **⚠️ DELETE setup.php after creating admin account!**
   - Right-click → Delete (or use FTP)

### Step 5: Start Using!

1. Go to: `http://localhost/website/login.php`
2. Login with your admin account
3. Start creating posts!

---

## First Steps as Admin

### 1. Create Your First Post
- Click "Create Post" button in sidebar
- Fill in title and content
- Select ministry section
- Click "Create Post"

### 2. View Posts on Different Sections
- Click menu items: Home, Personal Ministries, AMM, AYM, Woman Ministries
- See all approved posts

### 3. Manage Users & Posts
- Click "Admin Panel" (top right)
- View pending posts and approve/reject
- See all users and manage accounts

---

## User Accounts

### Creating Users
Users can self-register on the login page:
1. Click "Register" tab
2. Fill in details
3. Click "Create Account"

### User Permissions
- **Regular Users:**
  - View posts on all sections
  - Comment on posts
  - Like/Dislike posts
  - View their profile

- **Admins:**
  - Create/Edit/Delete posts
  - Auto-approve their own posts
  - Approve/Reject user posts
  - Manage user accounts
  - Access admin dashboard

---

## Features Overview

### Live Streaming 📺
- Admin can mark posts as "Live Stream"
- Shows live badge on posts
- Supports streaming URLs

### Comments 💬
- Click "Comments" on any post
- Add your thoughts
- View all comments on post detail page

### Reactions ❤️
- Like posts with 👍 button
- Dislike posts with 👎 button
- See reaction counts

### Posts 📝
- Create rich content posts
- Upload featured images
- Choose ministry section
- Auto-approve for admins
- Pending approval for users

---

## Customization Guide

### Change Colors
Edit `css/style.css` root variables:
```css
:root {
    --primary: #667eea;      /* Main blue */
    --secondary: #764ba2;    /* Purple */
    --accent: #f093fb;       /* Pink */
}
```

### Add New Ministry Section
1. Edit `index.php` - Add to nav-menu
2. Add to valid_sections array
3. Update select dropdown in create-post.php

### Change Website Name
1. Replace "Ministry Hub" with your name
2. In files: login.php, index.php, post-detail.php, profile.php, etc.
3. Update logo emoji 🙏 if desired

---

## Mobile Responsiveness

The website automatically adjusts for:
- 📱 Mobile: 480px and below
- 📱 Tablet: 481px - 768px
- 🖥️ Desktop: 769px and above

All features work perfectly on mobile!

---

## Important Security Notes

⚠️ **Before Going Live:**

1. **Delete setup.php** - It's a security risk!
   ```bash
   rm setup.php
   ```

2. **Update Database Password**
   ```php
   define('DB_PASS', 'your_strong_password');
   ```

3. **Change BASE_URL if not localhost**
   ```php
   define('BASE_URL', 'http://yourdomain.com/website/');
   ```

4. **Enable HTTPS** on your server

5. **Set proper folder permissions**
   ```bash
   chmod 755 website/
   chmod 755 website/uploads/
   chmod 644 website/index.php
   ```

---

## Troubleshooting

### Issue: "Can't connect to database"
**Solution:**
- Check MySQL is running
- Verify username/password in config.php
- Ensure database exists

### Issue: "Upload failed"
**Solution:**
- Check uploads folder permissions
- Verify file is image format
- Check file size (max 5MB)

### Issue: "Posts not showing"
**Solution:**
- Check post status in database
- Ensure post is "approved"
- Verify ministry section matches

### Issue: "Can't login"
**Solution:**
- Verify email/password is correct
- Check if account exists
- Clear browser cache and try again

---

## File Locations

```
website/
├── login.php              ← Login/Register page
├── index.php              ← Main dashboard
├── setup.php              ← DELETE AFTER SETUP
├── admin/
│   └── dashboard.php      ← Admin panel
├── includes/
│   └── config.php         ← Database config
├── api/
│   └── reaction.php       ← Like/Dislike API
├── css/
│   └── style.css          ← Styling
├── js/
│   └── script.js          ← JavaScript
└── uploads/               ← Images storage
```

---

## Getting Help

If something isn't working:

1. Check error messages in browser
2. Look at database in phpMyAdmin
3. Check file permissions
4. Read README.md for more details
5. Review database.sql schema

---

## Next Steps

🎉 **Congratulations! Your website is ready!**

Now:
- Create content
- Invite users
- Set up live streams
- Grow your community!

---

**Need More Help?** See README.md for detailed documentation.

**Version:** 1.0.0  
**Last Updated:** 2024
