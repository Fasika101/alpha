<?php
/**
 * MLM System Referring Tree
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();
$mlmData = new MLMData($db);

// Get current user profile data
$stmt = $db->prepare("SELECT up.first_name, up.last_name, COALESCE(pt.total_points, 0) AS points FROM users u LEFT JOIN user_profiles up ON u.id = up.user_id LEFT JOIN points pt ON u.id = pt.user_id WHERE u.id = ?");
$stmt->execute([$currentUser['id']]);
$userProfile = $stmt->fetch();

// Get direct downlines (children via position_id)
$positionChildrenStmt = $db->prepare("
    SELECT u.id, u.username, up.first_name, up.last_name, up.photo,
           COALESCE(pt.total_points, 0) AS points
    FROM users u
    LEFT JOIN user_profiles up ON u.id = up.user_id
    LEFT JOIN points pt ON u.id = pt.user_id
    WHERE u.position_id = ? AND u.status = 'active'
    ORDER BY u.created_at DESC
");
$positionChildrenStmt->execute([$currentUser['id']]);
$positionChildren = $positionChildrenStmt->fetchAll();

// Count total downlines (all levels)
$totalDownlines = $mlmData->countTotalDownlines($currentUser['id']);
$directChildren = count($positionChildren);

// Get total points from points table for current user
$totalPointsStmt = $db->prepare("
    SELECT IFNULL(total_points, 0) AS total_points
    FROM points
    WHERE user_id = ?
");
$totalPointsStmt->execute([$currentUser['id']]);
$totalPointsResult = $totalPointsStmt->fetch();
$totalPoints = (float)($totalPointsResult['total_points'] ?? 0);

// Get total earned from commissions table
$totalEarnedStmt = $db->prepare("
    SELECT IFNULL(SUM(amount), 0) AS total_earned
    FROM commissions
    WHERE user_id = ? AND status = 'paid'
");
$totalEarnedStmt->execute([$currentUser['id']]);
$totalEarnedResult = $totalEarnedStmt->fetch();
$totalEarned = (float)($totalEarnedResult['total_earned'] ?? 0);

$pageTitle = 'Referring Tree';
$currentPage = 'referring_tree';
include 'includes/header.php';
?>

<style>
    .tree-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .tree-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .tree-container {
        min-height: 500px;
        background: #fffef5;
        border-radius: 10px;
        padding: 1rem;
        position: relative;
        overflow-x: scroll;
        overflow-y: scroll;
        -webkit-overflow-scrolling: touch;
        touch-action: pan-x pan-y;
        border: 1px solid #FFD700;
        width: 100%;
        max-width: 100%;
        display: flex;
        justify-content: center;
        align-items: flex-start;
    }
    
    .tree-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: fit-content;
        min-height: fit-content;
        padding: 0.5rem 0;
        position: relative;
        width: max-content;
        height: max-content;
        margin: 0 auto;
    }
    
    .tree-node-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        margin: 0.5rem 0.3rem;
        position: relative;
    }
    
    .user-card {
        background: transparent;
        border: none;
        border-radius: 6px;
        padding: 0.5rem;
        min-width: 90px;
        max-width: 110px;
        text-align: center;
        box-shadow: none;
        cursor: pointer;
        transition: all 0.3s;
        position: relative;
        z-index: 2;
    }
    
    .user-card:hover {
        transform: translateY(-1px);
    }
    
    .user-card.expanded {
        background: transparent;
    }
    
    .user-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, #FFD700, #B8860B);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 0.3rem;
        color: white;
        font-weight: bold;
        font-size: 0.9rem;
    }
    
    .view-details-link {
        position: absolute;
        top: -6px;
        right: -6px;
        background:rgb(77, 194, 77);
        color: white;
        padding: 0.15rem 0.4rem;
        border-radius: 10px;
        font-size: 0.65rem;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.15rem;
        box-shadow: 0 2px 4px rgba(144,238,144,0.3);
        z-index: 10;
        white-space: nowrap;
    }
    
    .view-details-link:hover {
        background: #7CB342;
        color: white;
        text-decoration: none;
    }
    
    .view-details-link::after {
        content: '→';
        font-size: 0.7rem;
    }
    
    .username {
        font-weight: 600;
        color: #333;
        font-size: 0.75rem;
        margin-top: 0.2rem;
        word-break: break-word;
        line-height: 1.2;
    }
    
    .user-name {
        font-weight: 400;
        color: #6c757d;
        font-size: 0.65rem;
        margin-top: 0.15rem;
        word-break: break-word;
        line-height: 1.1;
    }
    
    .children-container {
        display: flex;
        justify-content: center;
        align-items: flex-start;
        gap: 0.3rem;
        flex-wrap: wrap;
        margin-top: 0.5rem;
        padding-top: 0.5rem;
        position: relative;
        width: 100%;
    }
    
    /* Vertical connector line from parent to children */
    .connector-vertical {
        width: 2px;
        height: 15px;
        background: #FFD700;
        margin: 0.3rem auto;
        position: relative;
        z-index: 1;
    }
    
    /* Vertical lines from horizontal line to each child */
    .children-container .tree-node-wrapper::before {
        content: '';
        position: absolute;
        top: -15px;
        left: 50%;
        transform: translateX(-50%);
        width: 2px;
        height: 15px;
        background: #FFD700;
        z-index: 1;
    }
    
    /* Horizontal line connector above children */
    .children-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: #FFD700;
        z-index: 1;
    }
    
    /* If only one child, adjust horizontal line */
    .children-container:has(.tree-node-wrapper:only-child)::before {
        left: 50%;
        right: auto;
        width: 2px;
        height: 15px;
        transform: translateX(-50%);
    }
    
    .children-container:has(.tree-node-wrapper:only-child) .tree-node-wrapper::before {
        display: none;
    }
    
    .loading {
        text-align: center;
        padding: 0.75rem;
        color: #6c757d;
        font-size: 0.8rem;
    }
    
    .no-downlines {
        text-align: center;
        padding: 0.75rem;
        color: #6c757d;
        font-size: 0.75rem;
        font-style: italic;
    }
    
    /* Mobile optimizations - Keep full size, just adjust container padding */
    @media (max-width: 768px) {
        .tree-card {
            padding: 1rem;
        }
        
        .tree-container {
            padding: 0.75rem;
            min-height: 400px;
            /* Ensure scrolling works on mobile - force horizontal scroll */
            overflow-x: scroll;
            overflow-y: scroll;
            -webkit-overflow-scrolling: touch;
            /* Prevent text selection during scroll */
            -webkit-user-select: none;
            user-select: none;
            /* Ensure horizontal scroll is always available */
            white-space: nowrap;
        }
        
        .tree-wrapper {
            /* Prevent wrapping on mobile - force horizontal layout */
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: max-content;
            width: max-content;
        }
        
        /* Keep tree nodes at full size - don't compact */
        .user-card {
            /* Keep original size - don't shrink */
            min-width: 90px;
            max-width: 110px;
            padding: 0.5rem;
            flex-shrink: 0;
        }
        
        .user-icon {
            /* Keep original size */
            width: 32px;
            height: 32px;
            font-size: 0.9rem;
        }
        
        .username {
            /* Keep original size */
            font-size: 0.75rem;
        }
        
        .view-details-link {
            /* Keep original size */
            font-size: 0.65rem;
            padding: 0.15rem 0.4rem;
            top: -6px;
            right: -6px;
        }
        
        .children-container {
            /* Keep original gap - don't reduce spacing */
            gap: 0.3rem;
            flex-wrap: nowrap;
            display: flex;
            min-width: max-content;
        }
        
        .tree-node-wrapper {
            flex-shrink: 0;
        }
        
        .connector-vertical {
            /* Keep original size */
            height: 15px;
        }
        
        .children-container .tree-node-wrapper::before {
            /* Keep original size */
            height: 15px;
            top: -15px;
        }
        
        .tree-header {
            padding: 1rem;
        }
        
        .tree-header .d-flex {
            flex-direction: column;
            gap: 1rem;
        }
        
        .tree-header input {
            width: 100% !important;
        }
    }
    
    /* Touch-friendly for mobile - ensure proper touch targets */
    @media (hover: none) and (pointer: coarse) {
        .user-card {
            /* Ensure minimum touch target size */
            min-height: 70px;
        }
        
        .view-details-link {
            min-height: 24px;
            min-width: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Improve scroll behavior on touch devices */
        .tree-container {
            overscroll-behavior: contain;
        }
    }
</style>

<!-- Tree Header -->
<div class="tree-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-diagram-3"></i> Referring Tree
            </h2>
            <p style="margin: 0; font-size: 0.9rem;">Visualize your referral network hierarchy</p>
        </div>
        <div class="d-flex gap-2">
            <input type="text" class="form-control form-control-sm" placeholder="Search user..." style="font-size: 0.85rem; width: 200px;">
            <button class="btn btn-light btn-sm" style="font-size: 0.85rem;">
                <i class="bi bi-download"></i> Export
            </button>
        </div>
    </div>
</div>

<!-- Tree View -->
<div class="tree-card">
    <div class="tree-container" id="treeContainer">
        <div class="tree-wrapper" id="treeWrapper">
            <!-- Tree will be rendered here -->
        </div>
    </div>
</div>

<!-- Tree Controls -->
<div class="tree-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-sliders"></i> Tree Controls
    </h5>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Zoom Level</label>
            <input type="range" class="form-range" min="50" max="200" value="100" id="zoomSlider">
            <small style="color: #6c757d;">Current: <span id="zoomValue">100%</span></small>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Display Options</label>
            <div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" checked id="showVolume">
                    <label class="form-check-label" style="font-size: 0.85rem;" for="showVolume">Show Volume</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" checked id="showRank">
                    <label class="form-check-label" style="font-size: 0.85rem;" for="showRank">Show Rank</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="showEarnings">
                    <label class="form-check-label" style="font-size: 0.85rem;" for="showEarnings">Show Earnings</label>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
            <i class="bi bi-zoom-in"></i> Zoom In
        </button>
        <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
            <i class="bi bi-zoom-out"></i> Zoom Out
        </button>
        <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
            <i class="bi bi-arrows-move"></i> Pan
        </button>
        <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
            <i class="bi bi-arrows-angle-contract"></i> Reset
        </button>
    </div>
</div>

<!-- Network Summary -->
<div class="tree-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-info-circle"></i> Network Summary
    </h5>
    
    <div class="row">
        <div class="col-md-3 mb-3">
            <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                <i class="bi bi-people" style="font-size: 2rem; color: #FFD700;"></i>
                <h3 style="font-size: 1.5rem; margin: 0.5rem 0; color: #FFD700;"><?php echo number_format($totalDownlines); ?></h3>
                <small style="color: #6c757d;">Total Downlines</small>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                <i class="bi bi-star-fill" style="font-size: 2rem; color: #28a745;"></i>
                <h3 style="font-size: 1.5rem; margin: 0.5rem 0; color: #28a745;"><?php echo number_format($totalPoints, 0); ?></h3>
                <small style="color: #6c757d;">Total Points</small>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                <i class="bi bi-trophy" style="font-size: 2rem; color: #ffc107;"></i>
                <h3 style="font-size: 1.5rem; margin: 0.5rem 0; color: #ffc107;"><?php echo number_format($directChildren); ?></h3>
                <small style="color: #6c757d;">Direct Children</small>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                <i class="bi bi-currency-dollar" style="font-size: 2rem; color: #f093fb;"></i>
                <h3 style="font-size: 1.5rem; margin: 0.5rem 0; color: #f093fb;">$<?php echo number_format($totalEarned, 2); ?></h3>
                <small style="color: #6c757d;">Total Earned</small>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->


<!-- User Details Modal -->
<div class="modal fade" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 15px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%); color: white; border-bottom: none; padding: 1.5rem;">
                <h5 class="modal-title" id="userDetailsModalLabel" style="font-size: 1.25rem; font-weight: 600;">
                    <i class="bi bi-person-circle"></i> User Details
                </h5>
                <button type="button" class="btn-close btn-close-white" onclick="closeModal()" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="userDetailsModalBody" style="padding: 0; background: white;">
                <div style="padding: 1.5rem;">
                    <!-- User Info Section -->
                    <div style="border-bottom: 1px solid #e0e0e0; padding-bottom: 1rem; margin-bottom: 1rem;">
                        <div style="margin-bottom: 0.75rem;">
                            <strong style="color: #333; font-size: 0.9rem;">Name:</strong>
                            <span id="modalUserName" style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;"></span>
                        </div>
                        <div style="margin-bottom: 0.75rem;">
                            <strong style="color: #333; font-size: 0.9rem;">Username:</strong>
                            <span id="modalUserUsername" style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;"></span>
                        </div>
                        <div>
                            <strong style="color: #333; font-size: 0.9rem;">Rank:</strong>
                            <span id="modalUserRank" style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;"></span>
                        </div>
                    </div>
                    
                    <!-- Network Statistics -->
                    <div style="border-bottom: 1px solid #e0e0e0; padding-bottom: 1rem; margin-bottom: 1rem;">
                        <div style="margin-bottom: 0.75rem;">
                            <strong style="color: #333; font-size: 0.9rem;">Direct Nodes:</strong>
                            <span id="modalDirectNodes" style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;"></span>
                        </div>
                        <div style="margin-bottom: 0.75rem;">
                            <strong style="color: #333; font-size: 0.9rem;">Downlines:</strong>
                            <span id="modalDownlines" style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;"></span>
                        </div>
                        <div>
                            <strong style="color: #333; font-size: 0.9rem;">GPV (Group Personal Volume):</strong>
                            <span id="modalGPV" style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;"></span>
                        </div>
                    </div>
                    
                    <!-- Downlines Pending GPV -->
                    <div style="margin-bottom: 1rem;">
                        <h6 style="color: #ff9800; font-weight: 600; margin-bottom: 0.75rem; font-size: 0.95rem;">Downlines Pending GPV</h6>
                        <div id="modalDownlinesList" style="max-height: 300px; overflow-y: auto; border: 1px solid #f0f0f0; border-radius: 8px; padding: 0.5rem;">
                            <!-- Downlines list will be populated here -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="border-top: 1px solid #e0e0e0; padding: 1rem 1.5rem; background: #f8f9fa;">
                <button type="button" class="btn btn-primary" onclick="closeModal()" style="width: 100%; background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%); border: none; padding: 0.75rem; font-weight: 600;">
                    Back To Genealogy
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
let currentRootUserId = <?php echo $currentUser['id']; ?>;
let expandedNodes = new Set();

// Initial tree load - only show root and direct children (no auto-expand)
document.addEventListener('DOMContentLoaded', function() {
    loadTree(currentRootUserId);
});

function loadTree(userId, appendTo = null) {
    const container = appendTo || document.getElementById('treeWrapper');
    
    if (!appendTo) {
        container.innerHTML = '<div class="loading">Loading tree...</div>';
        expandedNodes.clear();
    }
    
    // First, get root user info
    fetch(`api/get_user_info.php?user_id=${userId}`)
        .then(response => response.json())
        .then(userData => {
            if (!userData.success) {
                container.innerHTML = '<div class="loading">Error loading user</div>';
                return;
            }
            
            if (!appendTo) {
                container.innerHTML = '';
                // Render root user
                const rootNode = document.createElement('div');
                rootNode.className = 'tree-node-wrapper';
                rootNode.id = `node-${userId}`;
                
                const userCard = document.createElement('div');
                userCard.className = 'user-card';
                userCard.onclick = function(e) {
                    if (e.target.closest('.view-details-link')) return;
                    toggleNode(userId, userCard);
                };
                
                const viewDetailsLink = document.createElement('a');
                viewDetailsLink.href = `profile.php?user_id=${userId}`;
                viewDetailsLink.className = 'view-details-link';
                viewDetailsLink.textContent = 'View Details';
                
                const userIcon = document.createElement('div');
                userIcon.className = 'user-icon';
                userIcon.textContent = (userData.user.name || 'U').charAt(0).toUpperCase();
                
                const usernameDiv = document.createElement('div');
                usernameDiv.className = 'username';
                usernameDiv.textContent = userData.user.username;
                
                const userNameDiv = document.createElement('div');
                userNameDiv.className = 'user-name';
                userNameDiv.textContent = userData.user.name || '';
                
                userCard.appendChild(viewDetailsLink);
                userCard.appendChild(userIcon);
                userCard.appendChild(usernameDiv);
                if (userData.user.name && userData.user.name !== 'N/A') {
                    userCard.appendChild(userNameDiv);
                }
                
                rootNode.appendChild(userCard);
                container.appendChild(rootNode);
            }
            
            // Then load downlines for root user (only direct children, no auto-expand)
            if (!appendTo) {
                return fetch(`api/get_downlines.php?user_id=${userId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.downlines && data.downlines.length > 0) {
                            const connector = document.createElement('div');
                            connector.className = 'connector-vertical';
                            
                            const childrenContainer = document.createElement('div');
                            childrenContainer.className = 'children-container';
                            childrenContainer.id = `children-${userId}`;
                            
                            // Mark root as expanded (showing direct children only)
                            expandedNodes.add(userId);
                            const rootCard = document.querySelector(`#node-${userId} .user-card`);
                            if (rootCard) {
                                rootCard.classList.add('expanded');
                            }
                            
                            // Load direct children only (no auto-expand)
                            data.downlines.forEach(downline => {
                                renderUserNode(downline.id, childrenContainer, false, downline);
                            });
                            
                            const rootNode = document.getElementById(`node-${userId}`);
                            if (rootNode) {
                                rootNode.appendChild(connector);
                                rootNode.appendChild(childrenContainer);
                            }
                        }
                    });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (!appendTo) {
                container.innerHTML = '<div class="loading">Error loading tree</div>';
            }
        });
}

function renderUserNode(userId, container, isRoot = false, userData = null) {
    // If userData is provided, use it directly
    if (userData) {
        createNodeElement(userData, container, isRoot, userId);
        return;
    }
    
    // Otherwise fetch user details
    fetch(`api/get_user_info.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                createNodeElement(data.user, container, isRoot, userId);
            }
        })
        .catch(error => {
            console.error('Error fetching user:', error);
        });
}

function createNodeElement(userData, container, isRoot, userId = null) {
    const userIdToUse = userId || userData.id;
    const username = userData.username || 'N/A';
    const name = userData.name || 'N/A';
    const firstLetter = name.charAt(0).toUpperCase();
    
    const nodeDiv = document.createElement('div');
    nodeDiv.className = 'tree-node-wrapper';
    nodeDiv.id = `node-${userIdToUse}`;
    
    const userCard = document.createElement('div');
    userCard.className = 'user-card';
    userCard.onclick = function(e) {
        if (e.target.closest('.view-details-link')) return;
        toggleNode(userIdToUse, userCard);
    };
    
    const viewDetailsLink = document.createElement('a');
    viewDetailsLink.href = '#';
    viewDetailsLink.className = 'view-details-link';
    viewDetailsLink.textContent = 'View Details';
    viewDetailsLink.onclick = function(e) {
        e.preventDefault();
        e.stopPropagation();
        openUserModal(userIdToUse);
        return false;
    };
    
    const userIcon = document.createElement('div');
    userIcon.className = 'user-icon';
    userIcon.textContent = firstLetter;
    
    const usernameDiv = document.createElement('div');
    usernameDiv.className = 'username';
    usernameDiv.textContent = username;
    
    const userNameDiv = document.createElement('div');
    userNameDiv.className = 'user-name';
    userNameDiv.textContent = name !== 'N/A' ? name : '';
    
    userCard.appendChild(viewDetailsLink);
    userCard.appendChild(userIcon);
    userCard.appendChild(usernameDiv);
    if (name && name !== 'N/A') {
        userCard.appendChild(userNameDiv);
    }
    
    nodeDiv.appendChild(userCard);
    container.appendChild(nodeDiv);
}

function toggleNode(userId, userCard) {
    const nodeId = `node-${userId}`;
    const nodeElement = document.getElementById(nodeId);
    const childrenId = `children-${userId}`;
    const existingChildren = document.getElementById(childrenId);
    
    if (expandedNodes.has(userId)) {
        // Collapse
        if (existingChildren) {
            existingChildren.remove();
            // Also remove connector if it exists
            const connector = nodeElement.querySelector('.connector-vertical:last-child');
            if (connector && connector.nextSibling === existingChildren) {
                connector.remove();
            }
        }
        expandedNodes.delete(userId);
        userCard.classList.remove('expanded');
    } else {
        // Expand - load children on click only
        userCard.classList.add('expanded');
        expandedNodes.add(userId);
        
        // Check if children already loaded
        if (!existingChildren) {
            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'loading';
            loadingDiv.textContent = 'Loading...';
            loadingDiv.id = `loading-${userId}`;
            
            const connector = document.createElement('div');
            connector.className = 'connector-vertical';
            
            nodeElement.appendChild(connector);
            nodeElement.appendChild(loadingDiv);
            
            // Load children (only direct children, no auto-expand)
            loadChildrenRecursively(userId, nodeElement, childrenId);
        }
    }
}

function loadChildrenRecursively(userId, parentElement, childrenId) {
    const loadingEl = document.getElementById(`loading-${userId}`);
    
    fetch(`api/get_downlines.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (loadingEl) loadingEl.remove();
            
            if (data.success && data.downlines && data.downlines.length > 0) {
                const connector = document.createElement('div');
                connector.className = 'connector-vertical';
                
                const childrenContainer = document.createElement('div');
                childrenContainer.className = 'children-container';
                childrenContainer.id = childrenId;
                
                // Mark as expanded
                expandedNodes.add(userId);
                const userCard = parentElement.querySelector('.user-card');
                if (userCard) {
                    userCard.classList.add('expanded');
                }
                
                // Load only direct children (no auto-expand)
                data.downlines.forEach(downline => {
                    renderUserNode(downline.id, childrenContainer, false, downline);
                });
                
                parentElement.appendChild(connector);
                parentElement.appendChild(childrenContainer);
            } else {
                const noDownlines = document.createElement('div');
                noDownlines.className = 'no-downlines';
                noDownlines.textContent = 'No downlines';
                parentElement.appendChild(noDownlines);
            }
        })
        .catch(error => {
            console.error('Error loading children:', error);
            if (loadingEl) loadingEl.remove();
        });
}

function getNodeLevel(nodeElement) {
    let level = 0;
    let parent = nodeElement.parentElement;
    while (parent && parent.id !== 'treeWrapper') {
        if (parent.classList.contains('children-container')) {
            level++;
        }
        parent = parent.parentElement;
    }
    return level;
}

// Removed auto-expand function - nodes now expand only on click

// Zoom slider functionality
document.getElementById('zoomSlider').addEventListener('input', function() {
    document.getElementById('zoomValue').textContent = this.value + '%';
    const treeWrapper = document.getElementById('treeWrapper');
    if (treeWrapper) {
        treeWrapper.style.transform = `scale(${this.value / 100})`;
        treeWrapper.style.transformOrigin = 'top center';
    }
});


// Mobile touch support for tree area - improved for better scrolling
(function() {
    const treeArea = document.getElementById('treeContainer');
    if (!treeArea) return;
    
    let isDown = false;
    let startX, startY, scrollLeft, scrollTop;
    let isDragging = false;
    
    // Mouse events for desktop
    treeArea.addEventListener('mousedown', (e) => {
        // Don't interfere with clicks on user cards or links
        if (e.target.closest('.user-card') || e.target.closest('a')) return;
        
        isDown = true;
        isDragging = false;
        startX = e.pageX - treeArea.offsetLeft;
        startY = e.pageY - treeArea.offsetTop;
        scrollLeft = treeArea.scrollLeft;
        scrollTop = treeArea.scrollTop;
        treeArea.style.cursor = 'grabbing';
        e.preventDefault();
    });
    
    treeArea.addEventListener('mouseleave', () => {
        isDown = false;
        isDragging = false;
        treeArea.style.cursor = 'grab';
    });
    
    treeArea.addEventListener('mouseup', (e) => {
        if (isDown && !isDragging) {
            // If we didn't drag, allow click events
            const clickEvent = new MouseEvent('click', {
                bubbles: true,
                cancelable: true,
                view: window
            });
            e.target.dispatchEvent(clickEvent);
        }
        isDown = false;
        isDragging = false;
        treeArea.style.cursor = 'grab';
    });
    
    treeArea.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        isDragging = true;
        e.preventDefault();
        const x = e.pageX - treeArea.offsetLeft;
        const y = e.pageY - treeArea.offsetTop;
        const walkX = (x - startX) * 1.5;
        const walkY = (y - startY) * 1.5;
        treeArea.scrollLeft = scrollLeft - walkX;
        treeArea.scrollTop = scrollTop - walkY;
    });
    
    // Touch events for mobile - improved scrolling
    let touchStartX, touchStartY, initialScrollLeft, initialScrollTop;
    let touchStartTime;
    let isTouchDragging = false;
    
    treeArea.addEventListener('touchstart', (e) => {
        // Don't interfere with clicks on user cards or links
        if (e.target.closest('.user-card') || e.target.closest('a')) {
            return;
        }
        
        touchStartX = e.touches[0].pageX;
        touchStartY = e.touches[0].pageY;
        initialScrollLeft = treeArea.scrollLeft;
        initialScrollTop = treeArea.scrollTop;
        touchStartTime = Date.now();
        isTouchDragging = false;
    }, { passive: true });
    
    treeArea.addEventListener('touchmove', (e) => {
        // Don't interfere with clicks on user cards or links
        if (e.target.closest('.user-card') || e.target.closest('a')) {
            return;
        }
        
        if (e.touches.length === 1) {
            const touchX = e.touches[0].pageX;
            const touchY = e.touches[0].pageY;
            const diffX = touchStartX - touchX;
            const diffY = touchStartY - touchY;
            
            // If movement is significant, consider it dragging
            if (Math.abs(diffX) > 5 || Math.abs(diffY) > 5) {
                isTouchDragging = true;
            }
            
            treeArea.scrollLeft = initialScrollLeft + diffX;
            treeArea.scrollTop = initialScrollTop + diffY;
        }
    }, { passive: true });
    
    treeArea.addEventListener('touchend', (e) => {
        // Reset touch dragging state
        isTouchDragging = false;
    }, { passive: true });
    
    // Set initial cursor for desktop
    if (window.matchMedia('(hover: hover)').matches) {
        treeArea.style.cursor = 'grab';
    }
    
    // Ensure smooth scrolling on mobile
    treeArea.style.scrollBehavior = 'smooth';
})();

// User Details Modal Functions
function openUserModal(userId) {
    const modalElement = document.getElementById('userDetailsModal');
    if (!modalElement) {
        console.error('Modal element not found');
        alert('Modal not found. Please refresh the page.');
        return;
    }
    
    const modalBody = document.getElementById('userDetailsModalBody');
    if (!modalBody) {
        console.error('Modal body not found');
        return;
    }
    
    // Show loading state
    const loadingHtml = `
        <div style="padding: 1.5rem;">
            <div style="text-align: center; padding: 2rem;">
                <div class="spinner-border text-warning" role="status" style="width: 3rem; height: 3rem; border-width: 0.3rem;">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p style="margin-top: 1rem; color: #666;">Loading user details...</p>
            </div>
        </div>
    `;
    modalBody.innerHTML = loadingHtml;
    
    // Initialize and show modal - wait for Bootstrap to be available
    function showModal() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const modal = new bootstrap.Modal(modalElement);
            modal.show();
        } else {
            // Fallback: show modal manually
            modalElement.style.display = 'block';
            modalElement.classList.add('show');
            document.body.classList.add('modal-open');
            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            backdrop.id = 'modalBackdrop';
            backdrop.onclick = function() {
                closeModal();
            };
            document.body.appendChild(backdrop);
        }
    }
    
    // Try to show modal immediately, or wait for Bootstrap
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        showModal();
    } else {
        // Wait for Bootstrap to load
        const checkBootstrap = setInterval(() => {
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                clearInterval(checkBootstrap);
                showModal();
            }
        }, 100);
        
        // Timeout after 3 seconds
        setTimeout(() => {
            clearInterval(checkBootstrap);
            if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                showModal(); // Use fallback
            }
        }, 3000);
    }
    
    // Fetch user details
    fetch(`api/get_user_details.php?user_id=${userId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success && data.user) {
                const user = data.user;
                
                // Restore modal body structure
                modalBody.innerHTML = `
                    <div style="padding: 1.5rem;">
                        <!-- User Info Section -->
                        <div style="border-bottom: 1px solid #e0e0e0; padding-bottom: 1rem; margin-bottom: 1rem;">
                            <div style="margin-bottom: 0.75rem;">
                                <strong style="color: #333; font-size: 0.9rem;">Name:</strong>
                                <span style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;">${escapeHtml(user.name)}</span>
                            </div>
                            <div style="margin-bottom: 0.75rem;">
                                <strong style="color: #333; font-size: 0.9rem;">Username:</strong>
                                <span style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;">${escapeHtml(user.username)}</span>
                            </div>
                            <div>
                                <strong style="color: #333; font-size: 0.9rem;">Rank:</strong>
                                <span style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;">${escapeHtml(user.rank)}</span>
                            </div>
                        </div>
                        
                        <!-- Network Statistics -->
                        <div style="border-bottom: 1px solid #e0e0e0; padding-bottom: 1rem; margin-bottom: 1rem;">
                            <div style="margin-bottom: 0.75rem;">
                                <strong style="color: #333; font-size: 0.9rem;">Direct Nodes:</strong>
                                <span style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;">${user.direct_nodes}</span>
                            </div>
                            <div style="margin-bottom: 0.75rem;">
                                <strong style="color: #333; font-size: 0.9rem;">Downlines:</strong>
                                <span style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;">${user.downlines}</span>
                            </div>
                            <div>
                                <strong style="color: #333; font-size: 0.9rem;">GPV (Group Personal Volume):</strong>
                                <span style="color: #666; margin-left: 0.5rem; font-size: 0.9rem;">${formatNumber(user.gpv, 2)}</span>
                            </div>
                        </div>
                        
                        <!-- Downlines Pending GPV -->
                        <div style="margin-bottom: 1rem;">
                            <h6 style="color: #ff9800; font-weight: 600; margin-bottom: 0.75rem; font-size: 0.95rem;">Downlines Pending GPV</h6>
                            <div style="max-height: 300px; overflow-y: auto; border: 1px solid #f0f0f0; border-radius: 8px; padding: 0.5rem;">
                                ${user.downlines_list && user.downlines_list.length > 0 ? 
                                    user.downlines_list.map(downline => `
                                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid #f0f0f0;">
                                            <div style="flex: 1;">
                                                <div style="color: #333; font-weight: 500; font-size: 0.85rem;">${escapeHtml(downline.username)}</div>
                                                <div style="color: #666; font-size: 0.75rem; margin-top: 0.15rem;">${escapeHtml(downline.name)}</div>
                                            </div>
                                            <div style="text-align: right;">
                                                <div style="color: #666; font-size: 0.85rem;">${formatNumber(downline.total_points || 0, 0)}</div>
                                                <div style="color: #666; font-size: 0.7rem; margin-top: 0.15rem;">Points: ${formatNumber(downline.total_points || 0, 0)}</div>
                                            </div>
                                        </div>
                                    `).join('') : 
                                    '<div style="text-align: center; padding: 1rem; color: #999; font-size: 0.85rem;">No downlines found</div>'
                                }
                            </div>
                        </div>
                    </div>
                `;
            } else {
                modalBody.innerHTML = `
                    <div style="padding: 1.5rem;">
                        <div style="text-align: center; padding: 2rem; color: #dc3545;">
                            <i class="bi bi-exclamation-triangle" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                            <p>Error loading user details: ${data.error || 'Unknown error'}</p>
                        </div>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading user details:', error);
            modalBody.innerHTML = `
                <div style="padding: 1.5rem;">
                    <div style="text-align: center; padding: 2rem; color: #dc3545;">
                        <i class="bi bi-exclamation-triangle" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                        <p>Error loading user details. Please try again.</p>
                        <small style="color: #999;">${escapeHtml(error.message)}</small>
                    </div>
                </div>
            `;
        });
}

function closeModal() {
    const modalElement = document.getElementById('userDetailsModal');
    const backdrop = document.getElementById('modalBackdrop');
    
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const modal = bootstrap.Modal.getInstance(modalElement);
        if (modal) {
            modal.hide();
        }
    } else {
        modalElement.style.display = 'none';
        modalElement.classList.remove('show');
        document.body.classList.remove('modal-open');
        if (backdrop) {
            backdrop.remove();
        }
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatNumber(number, decimals = 0) {
    return parseFloat(number).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}
</script>





