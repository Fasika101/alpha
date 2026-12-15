<?php
/**
 * MLM System Admin Chat
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Chat';
$currentPage = 'admin_chat';
include 'includes/header.php';
?>

<style>
    .chat-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .chat-container {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        overflow: hidden;
        height: calc(100vh - 250px);
        display: flex;
    }
    .chat-sidebar {
        width: 300px;
        border-right: 1px solid #f0f0f0;
        overflow-y: auto;
    }
    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    .chat-list-item {
        padding: 1rem;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: background 0.3s;
    }
    .chat-list-item:hover {
        background: #f8f9fa;
    }
    .chat-list-item.active {
        background: #f0f7ff;
        border-left: 3px solid #FFD700;
    }
    .messages-container {
        flex: 1;
        overflow-y: auto;
        padding: 1rem;
        background: #f8f9fa;
    }
    .message {
        margin-bottom: 1rem;
        padding: 0.75rem;
        border-radius: 10px;
        max-width: 70%;
    }
    .message.sent {
        background: linear-gradient(135deg, #FFD700, #B8860B);
        color: white;
        margin-left: auto;
    }
    .message.received {
        background: white;
        border: 1px solid #f0f0f0;
    }
    .chat-input-area {
        padding: 1rem;
        border-top: 1px solid #f0f0f0;
        background: white;
    }
    @media (max-width: 767px) {
        .chat-container {
            flex-direction: column;
        }
        .chat-sidebar {
            width: 100%;
            height: 200px;
        }
    }
</style>

<!-- Chat Header -->
<div class="chat-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-chat-dots"></i> Admin Chat
            </h2>
            <p style="margin: 0; font-size: 0.9rem;">Communicate with users and broadcast messages</p>
        </div>
        <button class="btn btn-light" style="font-size: 0.85rem;">
            <i class="bi bi-broadcast"></i> Broadcast Message
        </button>
    </div>
</div>

<!-- Chat Container -->
<div class="chat-container">
    <!-- Sidebar - Chat List -->
    <div class="chat-sidebar">
        <div style="padding: 1rem; border-bottom: 1px solid #f0f0f0;">
            <input type="text" class="form-control" placeholder="Search conversations..." style="font-size: 0.85rem;">
        </div>
        
        <div class="chat-list-item">
            <div class="d-flex align-items-center">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #FFD700, #B8860B); display: flex; align-items: center; justify-content: center; margin-right: 0.75rem; color: white; font-weight: bold;">
                    JD
                </div>
                <div style="flex: 1;">
                    <strong style="font-size: 0.85rem;">John Doe</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Hey, I have a question...</p>
                </div>
                <span style="font-size: 0.7rem; color: #6c757d;">2m ago</span>
            </div>
        </div>
        
        <div class="chat-list-item active">
            <div class="d-flex align-items-center">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #f093fb, #f5576c); display: flex; align-items: center; justify-content: center; margin-right: 0.75rem; color: white; font-weight: bold;">
                    SM
                </div>
                <div style="flex: 1;">
                    <strong style="font-size: 0.85rem;">Sarah Miller</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">When will I receive my commission?</p>
                </div>
                <span style="font-size: 0.7rem; color: #6c757d;">1h ago</span>
            </div>
        </div>
        
        <div class="chat-list-item">
            <div class="d-flex align-items-center">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #43e97b, #38f9d7); display: flex; align-items: center; justify-content: center; margin-right: 0.75rem; color: white; font-weight: bold;">
                    MK
                </div>
                <div style="flex: 1;">
                    <strong style="font-size: 0.85rem;">Mike Khan</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Thanks for your help!</p>
                </div>
                <span style="font-size: 0.7rem; color: #6c757d;">3h ago</span>
            </div>
        </div>
    </div>
    
    <!-- Main Chat Area -->
    <div class="chat-main">
        <!-- Messages Header -->
        <div style="padding: 1rem; border-bottom: 1px solid #f0f0f0; background: white;">
            <div class="d-flex align-items-center">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #f093fb, #f5576c); display: flex; align-items: center; justify-content: center; margin-right: 0.75rem; color: white; font-weight: bold;">
                    SM
                </div>
                <div>
                    <strong style="font-size: 0.9rem;">Sarah Miller</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Online</p>
                </div>
            </div>
        </div>
        
        <!-- Messages -->
        <div class="messages-container">
            <div class="message received">
                <strong style="font-size: 0.75rem; color: #6c757d;">Sarah Miller</strong>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem;">Hello, I have a question about my commission. When will I receive it?</p>
                <span style="font-size: 0.7rem; color: #6c757d;">10:30 AM</span>
            </div>
            
            <div class="message sent">
                <p style="margin: 0; font-size: 0.85rem;">Hi Sarah! Your commission will be processed within 2-3 business days. We'll send you a notification once it's done.</p>
                <span style="font-size: 0.7rem; opacity: 0.8;">10:32 AM</span>
            </div>
            
            <div class="message received">
                <strong style="font-size: 0.75rem; color: #6c757d;">Sarah Miller</strong>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem;">Great! Thank you for the quick response.</p>
                <span style="font-size: 0.7rem; color: #6c757d;">10:33 AM</span>
            </div>
            
            <div class="message sent">
                <p style="margin: 0; font-size: 0.85rem;">You're welcome! Is there anything else I can help you with?</p>
                <span style="font-size: 0.7rem; opacity: 0.8;">10:34 AM</span>
            </div>
        </div>
        
        <!-- Input Area -->
        <div class="chat-input-area">
            <div class="input-group">
                <button class="btn btn-outline-secondary" style="font-size: 0.85rem;">
                    <i class="bi bi-paperclip"></i>
                </button>
                <input type="text" class="form-control" placeholder="Type a message..." style="font-size: 0.85rem;">
                <button class="btn btn-primary" style="font-size: 0.85rem;">
                    <i class="bi bi-send"></i> Send
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Notification Templates -->
<div class="system-card" style="background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-top: 1.5rem;">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-bell"></i> Message Templates
    </h5>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
        <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
            <strong style="font-size: 0.85rem;">Welcome Message</strong>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Send to new users</p>
            <button class="btn btn-sm btn-outline-primary w-100 mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
        
        <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
            <strong style="font-size: 0.85rem;">Commission Alert</strong>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Commission earned notification</p>
            <button class="btn btn-sm btn-outline-primary w-100 mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
        
        <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
            <strong style="font-size: 0.85rem;">Rank Achievement</strong>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">New rank unlocked message</p>
            <button class="btn btn-sm btn-outline-primary w-100 mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





