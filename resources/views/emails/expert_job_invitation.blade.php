<!DOCTYPE html>
<html>
<head>
    <style>
        .email-card { font-family: Arial, sans-serif; max-width: 600px; margin: auto; border: 1px solid #eee; border-radius: 10px; padding: 20px; }
        .header { text-align: center; color: #FF6B35; }
        .details { background: #f9f9f9; padding: 15px; border-radius: 8px; margin: 20px 0; }
        .btn { display: block; text-align: center; background: #FF6B35; color: white; padding: 12px; text-decoration: none; border-radius: 5px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="email-card">
        <h2 class="header">🎯 Nayi Job Invitation!</h2>
        <p>Hi <strong>{{ $notifiable->fname }}</strong>,</p>
        <p>Business Developer <strong>{{ $bd->fname }}</strong> ne aapko ek naye project ke liye select kiya hai.</p>
        
        <div class="details">
            <p><strong>Project Title:</strong> {{ $buyerRequest->title }}</p>
            <p><strong>Budget:</strong> ${{ $buyerRequest->budget ?? 'Custom' }}</p>
        </div>

        <p>Kiya aap is project par kaam karne mein interested hain? Niche diye gaye button par click karke response dein.</p>
        
        <a href="{{ url('/job-invitations/' . $invitation->id) }}" class="btn">View Invitation Details</a>
        
        <p style="margin-top: 30px; font-size: 12px; color: #888;">
            Team GrapeTask
        </p>
    </div>
</body>
</html>