# Ministry Hub API Documentation

## Overview

The Ministry Hub API provides endpoints for managing reactions (likes/dislikes) on posts. All endpoints use JSON format and require user authentication.

## Base URL

```
http://localhost/website/api/
```

## Authentication

All API requests must be made by authenticated users (session-based). Include session cookies with requests.

---

## Endpoints

### 1. Toggle Reaction (Like/Dislike)

**Endpoint:** `POST /api/reaction.php`

**Description:** Add, remove, or toggle user reaction on a post

**Request Body:**
```json
{
    "post_id": 1,
    "reaction_type": "like"
}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| post_id | integer | Yes | ID of the post |
| reaction_type | string | Yes | Either "like" or "dislike" |

**Response (Success):**
```json
{
    "success": true
}
```

**Response (Error):**
```json
{
    "success": false,
    "error": "Invalid data"
}
```

**Status Codes:**
- 200: Success
- 400: Invalid data
- 401: Unauthorized

**Behavior:**
- If user hasn't reacted: Creates new reaction
- If user liked and likes again: Removes like
- If user liked and dislikes: Changes to dislike
- Only one reaction per user per post

**Example JavaScript:**
```javascript
async function likePost(postId) {
    const response = await fetch('api/reaction.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            post_id: postId,
            reaction_type: 'like'
        })
    });
    
    const data = await response.json();
    if (data.success) {
        console.log('Reaction updated!');
    }
}
```

---

## Database Schema

### reactions table

```sql
CREATE TABLE reactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction_type ENUM('like', 'dislike') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reaction (post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

---

## Error Handling

All errors are returned in JSON format:

```json
{
    "success": false,
    "error": "Error message here"
}
```

**Common Errors:**
- `"Invalid data"` - Missing or invalid parameters
- `"User not authenticated"` - Session expired or invalid
- `"Post not found"` - Post ID doesn't exist

---

## Rate Limiting

Currently no rate limiting is enforced, but it's recommended to add:

```php
// Add to API endpoints for rate limiting
$user_id = $_SESSION['user']['id'];
$last_request = $_SESSION['last_request'] ?? 0;
$current_time = time();

if (($current_time - $last_request) < 1) {
    echo json_encode(['success' => false, 'error' => 'Too many requests']);
    exit;
}

$_SESSION['last_request'] = $current_time;
```

---

## JavaScript Helper Functions

### Simple Like Toggle

```javascript
function toggleLike(postId) {
    fetch('api/reaction.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            post_id: postId,
            reaction_type: 'like'
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload(); // Refresh to see updated counts
        }
    });
}

function toggleDislike(postId) {
    fetch('api/reaction.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            post_id: postId,
            reaction_type: 'dislike'
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}
```

### Advanced with Status Updates

```javascript
async function updateReaction(postId, reactionType) {
    try {
        const response = await fetch('api/reaction.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                post_id: postId,
                reaction_type: reactionType
            })
        });

        if (!response.ok) {
            throw new Error('API request failed');
        }

        const data = await response.json();

        if (data.success) {
            // Update UI without reload
            const likeBtn = document.querySelector(`[data-post="${postId}"][data-type="like"]`);
            const dislikeBtn = document.querySelector(`[data-post="${postId}"][data-type="dislike"]`);
            
            if (reactionType === 'like') {
                likeBtn.classList.toggle('active');
                dislikeBtn.classList.remove('active');
            } else {
                dislikeBtn.classList.toggle('active');
                likeBtn.classList.remove('active');
            }

            return true;
        } else {
            console.error('Error:', data.error);
            return false;
        }
    } catch (error) {
        console.error('Request failed:', error);
        return false;
    }
}
```

---

## Frontend Implementation

### HTML Structure

```html
<div class="post-card" id="post-1">
    <div class="post-actions-bar">
        <button class="action like-btn" data-post="1" data-type="like" onclick="updateReaction(1, 'like')">
            👍 Like <span class="count">5</span>
        </button>
        <button class="action dislike-btn" data-post="1" data-type="dislike" onclick="updateReaction(1, 'dislike')">
            👎 Dislike <span class="count">2</span>
        </button>
    </div>
</div>
```

### CSS for Active State

```css
.action.active {
    background-color: rgba(102, 126, 234, 0.1);
    border-color: #667eea;
    color: #667eea;
}

.like-btn.active {
    border-color: #51cf66;
    color: #51cf66;
}

.dislike-btn.active {
    border-color: #ff6b6b;
    color: #ff6b6b;
}
```

---

## Future API Endpoints

These endpoints could be added:

### Get Reactions for a Post
```
GET /api/reactions.php?post_id=1
```

### Get User Reactions
```
GET /api/user-reactions.php
```

### Get Trending Posts
```
GET /api/trending.php
```

### Comments API
```
POST /api/comments.php - Add comment
DELETE /api/comments.php - Delete comment
GET /api/comments.php - Get comments for post
```

---

## Performance Tips

1. **Cache Reaction Counts**
   ```sql
   -- Update post reactions cache
   UPDATE posts 
   SET likes_count = (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND reaction_type = 'like')
   WHERE id = ?;
   ```

2. **Use AJAX Wisely**
   - Don't make unnecessary requests
   - Batch multiple reactions if possible
   - Debounce rapid clicks

3. **Database Indexes**
   ```sql
   CREATE INDEX idx_post_user ON reactions(post_id, user_id);
   CREATE INDEX idx_user ON reactions(user_id);
   ```

---

## Security Considerations

✅ **Current Security:**
- Session-based authentication required
- User cannot see other users' sessions
- SQL injection protection via prepared statements
- Unique constraint prevents duplicate reactions

⚠️ **Recommended Enhancements:**
- Add CSRF tokens
- Rate limiting per user
- Input validation on frontend
- Log suspicious activity
- Consider JWT tokens for mobile apps

---

## Testing the API

### Using cURL

```bash
# Like a post
curl -X POST http://localhost/website/api/reaction.php \
  -H "Content-Type: application/json" \
  -d '{"post_id": 1, "reaction_type": "like"}' \
  -b "PHPSESSID=your_session_id"

# Dislike a post
curl -X POST http://localhost/website/api/reaction.php \
  -H "Content-Type: application/json" \
  -d '{"post_id": 1, "reaction_type": "dislike"}' \
  -b "PHPSESSID=your_session_id"
```

### Using Browser Console

```javascript
// Login first, then run in console:
fetch('api/reaction.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({post_id: 1, reaction_type: 'like'})
})
.then(r => r.json())
.then(d => console.log(d));
```

---

## Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0.0 | 2024 | Initial release with reaction API |

---

## Support

For API issues:
1. Check response error messages
2. Verify user is logged in
3. Confirm post exists
4. Check browser console for JavaScript errors
5. Review database structure

---

**Last Updated:** 2024  
**Status:** Stable ✓
