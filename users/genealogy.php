<?php
/**
 * MLM System Genealogy Tree - Expandable Tree View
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

$pageTitle = 'Genealogy';
$currentPage = 'genealogy';
include 'includes/header.php';
?>

<style>
    .genealogy-container {
        background: white;
        border-radius: 10px;
        padding: 1rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }
    
    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .stat-card {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        border-radius: 8px;
        padding: 1rem;
        color: white;
        box-shadow: 0 2px 8px rgba(184, 134, 11, 0.3);
        text-align: center;
    }
    
    .stat-card h3 {
        font-size: 2rem;
        font-weight: bold;
        margin: 0 0 0.5rem 0;
        color: white;
    }
    
    .stat-card p {
        font-size: 0.85rem;
        margin: 0;
        opacity: 0.95;
    }
    
    .info-note {
        background: #fff9e6;
        color: #856404;
        padding: 0.5rem 0.75rem;
        border-radius: 5px;
        margin-bottom: 0.75rem;
        font-size: 0.8rem;
        border-left: 4px solid #FFD700;
    }
    
    .tree-area {
        min-height: 300px;
        padding: 1rem;
        background: #fffef5;
        border-radius: 5px;
        position: relative;
        overflow-x: auto;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        touch-action: pan-x pan-y;
        border: 1px solid #FFD700;
        width: 100%;
        max-width: 100%;
    }
    
    .tree-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: fit-content;
        min-height: fit-content;
        padding: 0.5rem 0;
        position: relative;
        width: max-content;
        height: max-content;
    }
    
    .tree-node {
        display: flex;
        flex-direction: column;
        align-items: center;
        margin: 0.5rem 0.3rem;
        position: relative;
    }
    
    .user-card {
        background: white;
        border: 2px solid #FFD700;
        border-radius: 6px;
        padding: 0.5rem;
        min-width: 90px;
        max-width: 110px;
        text-align: center;
        box-shadow: 0 2px 4px rgba(255, 215, 0, 0.2);
        cursor: pointer;
        transition: all 0.3s;
        position: relative;
        z-index: 2;
    }
    
    .user-card:hover {
        border-color: #B8860B;
        box-shadow: 0 3px 8px rgba(255, 215, 0, 0.4);
        transform: translateY(-1px);
    }
    
    .user-card.expanded {
        border-color: #B8860B;
        background: #fffef5;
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
        background: #dc3545;
        color: white;
        padding: 0.15rem 0.4rem;
        border-radius: 10px;
        font-size: 0.65rem;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.15rem;
        box-shadow: 0 2px 4px rgba(220,53,69,0.3);
        z-index: 10;
        white-space: nowrap;
    }
    
    .view-details-link:hover {
        background: #c82333;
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
    
    /* Horizontal line above children */
    .connector-horizontal {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: #FFD700;
        z-index: 1;
    }
    
    /* Vertical lines from horizontal line to each child */
    .children-container .tree-node::before {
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
    .children-container:has(> .tree-node:only-child)::before {
        left: 50%;
        right: auto;
        width: 2px;
        height: 15px;
        transform: translateX(-50%);
    }
    
    .children-container > .tree-node:only-child::before {
        display: none;
    }
    
    .branch {
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .member-stat {
        background: #fff9e6;
        border: 1px solid #FFD700;
        border-radius: 8px;
        padding: 0.75rem 0.5rem;
        height: 100%;
    }
    
    .member-stat small {
        display: block;
        color: #856404;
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
    
    .empty-tree {
        text-align: center;
        padding: 2rem;
        color: #6c757d;
    }
    
    .empty-tree i {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        opacity: 0.5;
    }
    
    /* Mobile optimizations - Keep full size, just adjust container padding */
    @media (max-width: 768px) {
        .genealogy-container {
            padding: 0.75rem;
        }
        
        .stats-cards {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
        
        .stat-card {
            padding: 0.75rem;
        }
        
        .stat-card h3 {
            font-size: 1.5rem;
        }
        
        .info-note {
            font-size: 0.75rem;
            padding: 0.5rem;
        }
        
        .tree-area {
            padding: 0.75rem;
            min-height: 400px;
            /* Ensure scrolling works on mobile */
            overflow-x: scroll;
            overflow-y: scroll;
            -webkit-overflow-scrolling: touch;
            /* Prevent text selection during scroll */
            -webkit-user-select: none;
            user-select: none;
        }
        
        /* Keep tree nodes at full size - don't compact */
        .user-card {
            /* Keep original size */
            min-width: 90px;
            max-width: 110px;
            padding: 0.5rem;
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
            /* Keep original gap */
            gap: 0.3rem;
        }
        
        .connector-vertical {
            /* Keep original size */
            height: 15px;
        }
        
        .children-container .tree-node::before {
            /* Keep original size */
            height: 15px;
            top: -15px;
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
        .tree-area {
            overscroll-behavior: contain;
        }
    }
</style>

<div class="genealogy-container">
    <div class="stats-cards">
        <div class="stat-card">
            <h3><?php echo number_format($totalDownlines); ?></h3>
            <p>Total Downlines</p>
        </div>
        <div class="stat-card">
            <h3><?php echo number_format($directChildren); ?></h3>
            <p>Direct Downline</p>
        </div>
    </div>
    
    <div class="info-note">
        <strong>Note:</strong> Click on a username to open or close their direct downline. You can go down as many levels as you like. Click <strong>View Details</strong> to see a member's rank and points.
    </div>
    
    <div class="tree-area" id="treeArea">
        <div class="tree-wrapper" id="treeWrapper">
            <!-- Tree will be rendered here -->
        </div>
    </div>
</div>

<!-- Member details pop-up -->
<div class="modal fade" id="memberModal" tabindex="-1" aria-labelledby="memberModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%); color: white; border-bottom: none;">
                <h5 class="modal-title" id="memberModalLabel"><i class="bi bi-person-circle"></i> Member Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="memberModalBody"></div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
const rootUserId = <?php echo (int)$currentUser['id']; ?>;

document.addEventListener('DOMContentLoaded', loadTree);

function fetchJson(url) {
    return fetch(url).then(response => response.json()).then(data => {
        if (!data.success) throw new Error(data.error || 'Request failed');
        return data;
    });
}

// Show the logged-in member with their direct downline already open
function loadTree() {
    const wrapper = document.getElementById('treeWrapper');
    wrapper.innerHTML = '<div class="loading">Loading tree...</div>';

    fetchJson(`api/get_user_info.php?user_id=${rootUserId}`)
        .then(data => {
            wrapper.innerHTML = '';
            const node = createNode(data.user);
            wrapper.appendChild(node);
            toggleNode(node);
        })
        .catch(error => {
            console.error('Error loading tree:', error);
            wrapper.innerHTML = '<div class="loading">Error loading tree</div>';
        });
}

function createNode(user) {
    const node = document.createElement('div');
    node.className = 'tree-node';
    node.dataset.userId = user.id;

    const card = document.createElement('div');
    card.className = 'user-card';
    card.addEventListener('click', () => toggleNode(node));

    const details = document.createElement('a');
    details.href = '#';
    details.className = 'view-details-link';
    details.textContent = 'View Details';
    details.addEventListener('click', e => {
        e.preventDefault();
        e.stopPropagation();
        showMemberDetails(user.id);
    });

    const icon = document.createElement('div');
    icon.className = 'user-icon';
    icon.textContent = (user.name || 'U').charAt(0).toUpperCase();

    const username = document.createElement('div');
    username.className = 'username';
    username.textContent = user.username || 'N/A';

    card.append(details, icon, username);
    node.appendChild(card);
    return node;
}

// Open or close a member's direct downline. Works at any depth: each level loads when it is opened.
function toggleNode(node) {
    const card = node.querySelector(':scope > .user-card');
    const openBranch = node.querySelector(':scope > .branch');

    if (openBranch) {
        keepInPlace(card, () => openBranch.remove());
        card.classList.remove('expanded');
        return;
    }

    card.classList.add('expanded');
    const branch = document.createElement('div');
    branch.className = 'branch';
    branch.innerHTML = '<div class="loading">Loading...</div>';
    node.appendChild(branch);

    fetchJson(`api/get_downlines.php?user_id=${node.dataset.userId}`)
        .then(data => {
            if (data.downlines.length === 0) {
                branch.innerHTML = '<div class="no-downlines">No downlines</div>';
                return;
            }
            const children = document.createElement('div');
            children.className = 'children-container';
            data.downlines.forEach(downline => children.appendChild(createNode(downline)));

            const connector = document.createElement('div');
            connector.className = 'connector-vertical';
            keepInPlace(card, () => branch.replaceChildren(connector, children));
        })
        .catch(error => {
            console.error('Error loading downline:', error);
            branch.innerHTML = '<div class="no-downlines">Could not load. Click again to retry.</div>';
        });
}

// Wide branches re-center the tree; scroll so the clicked member stays where it was
function keepInPlace(card, change) {
    const treeArea = document.getElementById('treeArea');
    const before = card.getBoundingClientRect().left;
    change();
    treeArea.scrollBy({ left: card.getBoundingClientRect().left - before, behavior: 'instant' });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

let detailsRequest = 0;

function showMemberDetails(userId) {
    const body = document.getElementById('memberModalBody');
    const request = ++detailsRequest; // ignore a slow answer for a member opened earlier
    body.innerHTML = '<div class="loading">Loading...</div>';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('memberModal')).show();

    fetchJson(`api/get_user_details.php?user_id=${encodeURIComponent(userId)}`)
        .then(({ user }) => {
            if (request !== detailsRequest) return;
            const row = (label, value) => `<tr><th style="width: 45%;">${label}</th><td>${value}</td></tr>`;
            body.innerHTML = `
                <div class="text-center mb-3">
                    <div style="font-size: 1.1rem; font-weight: 600;">${escapeHtml(user.name)}</div>
                    <div class="text-muted">@${escapeHtml(user.username)}</div>
                </div>
                <div class="row g-2 mb-3 text-center">
                    <div class="col-6"><div class="member-stat">
                        <small>Rank</small><strong>${escapeHtml(user.saved_rank)}</strong>
                    </div></div>
                    <div class="col-6"><div class="member-stat">
                        <small>Points</small><strong>${Number(user.points).toLocaleString('en-US', { maximumFractionDigits: 2 })}</strong>
                    </div></div>
                </div>
                <table class="table table-sm mb-0">
                    ${row('User ID', Number(user.id))}
                    ${row('Direct Downline', Number(user.direct_nodes).toLocaleString('en-US'))}
                    ${row('Total Downlines', Number(user.downlines).toLocaleString('en-US'))}
                </table>`;
        })
        .catch(error => {
            if (request !== detailsRequest) return;
            console.error('Error loading member details:', error);
            body.innerHTML = '<div class="text-center text-danger p-3">Could not load the details. Please try again.</div>';
        });
}

// Mobile touch support for tree area - improved for better scrolling
(function() {
    const treeArea = document.getElementById('treeArea');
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

// Prevent zoom on double tap for mobile
let lastTouchEnd = 0;
document.addEventListener('touchend', function(event) {
    const now = Date.now();
    if (now - lastTouchEnd <= 300) {
        event.preventDefault();
    }
    lastTouchEnd = now;
}, false);

</script>
