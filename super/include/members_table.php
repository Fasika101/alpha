<?php
/**
 * Members table shared by members.php and members-new.php. Rows come page by page from
 * api/members_data.php, and there is one pop-up of each kind for the whole page.
 * Set $membersQuery (filters for the API) and optionally $membersAllowDelete before including.
 */
$membersAllowDelete = $membersAllowDelete ?? false;
?>
<table id="members-table" class="table table-striped table-bordered nowrap w-100">
    <thead>
        <tr>
            <th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Phone</th><th>Country</th>
            <th>Package</th><th>Points</th><th>Status</th><th>Role</th><th>Joined</th><th>Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

<!-- Status & role -->
<div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalTitle">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statusModalTitle">Update Status &amp; Role - <span class="member-username"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="user_id">
                <div class="mb-3">
                    <label class="form-label" for="memberStatus">Status</label>
                    <select name="status" id="memberStatus" class="form-select" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="memberRole">Role</label>
                    <select name="role" id="memberRole" class="form-select" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="update_both" class="btn btn-primary">Update Both</button>
            </div>
        </form>
    </div>
</div>

<!-- Member details -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalTitle">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewModalTitle">Member Details - <span class="member-username"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="viewModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php if ($membersAllowDelete): ?>
<!-- Delete (only offered for members without package purchases; the server checks again) -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">Delete User - <span class="member-username"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="user_id">
                <div class="alert alert-warning"><i class="ri-alert-line"></i> <strong>Warning:</strong> This action cannot be undone!</div>
                <p>Are you sure you want to delete user <strong class="member-username"></strong>?</p>
                <p class="text-muted">This will permanently delete:</p>
                <ul class="text-muted">
                    <li>User account</li>
                    <li>User profile</li>
                    <li>All associated data (points, wallets, commissions, etc.)</li>
                </ul>
                <p class="text-success"><i class="ri-check-line"></i> This user has no package purchases, so deletion is allowed.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="delete_user" class="btn btn-danger">Delete User</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
// Runs after jQuery and DataTables, which are loaded at the bottom of the page
window.addEventListener('DOMContentLoaded', function () {
    const api = 'api/members_data.php';
    const allowDelete = <?php echo json_encode($membersAllowDelete); ?>;
    const text = $.fn.dataTable.render.text();
    const statusColors = { active: 'success', inactive: 'secondary', suspended: 'danger' };
    const badge = (color, label) => `<span class="badge bg-${color}">${label}</span>`;
    const button = (color, modal, icon, label) =>
        `<button type="button" class="btn btn-sm btn-${color}" data-member-modal="${modal}" title="${label}" aria-label="${label}"><i class="${icon}"></i></button>`;

    $.fn.dataTable.ext.errMode = 'none';
    const table = $('#members-table').on('error.dt', function () {
        $('#members-table tbody').html('<tr><td colspan="12" class="text-center text-danger">Could not load members. Refresh the page, and log in again if asked.</td></tr>');
        $('.dataTables_processing').hide();
    }).DataTable({
        serverSide: true,
        processing: true,
        searchDelay: 400,
        ajax: { url: api, data: d => Object.assign({
            draw: d.draw, start: d.start, length: d.length, order: d.order, search: { value: d.search.value }
        }, <?php echo json_encode((object)$membersQuery, JSON_HEX_TAG | JSON_HEX_AMP); ?>) },
        responsive: false,
        scrollX: true,
        autoWidth: false,
        order: [[0, 'desc']],
        columns: [
            { data: 'id', width: '60px', className: 'text-center' },
            { data: 'username', width: '150px', render: text },
            { data: 'name', width: '200px', render: text },
            { data: 'email', width: '220px', render: text },
            { data: 'phone', width: '140px', render: text },
            { data: 'country', width: '140px', render: text },
            { data: 'package', width: '160px', render: text },
            { data: 'points', width: '100px', className: 'text-center' },
            { data: 'status', width: '110px', render: s => statusColors[s] ? badge(statusColors[s], s[0].toUpperCase() + s.slice(1)) : '' },
            { data: 'role', width: '100px', render: r => r === 'admin' ? badge('primary', 'Admin') : badge('info', 'User') },
            { data: 'joined', width: '140px' },
            { data: null, width: '120px', orderable: false, render: m => '<div class="btn-group" role="group">'
                + button('primary', 'statusModal', 'ri-settings-3-line', 'Update status and role')
                + button('info', 'viewModal', 'ri-eye-line', 'View details')
                + (allowDelete && m.can_delete ? button('danger', 'deleteModal', 'ri-delete-bin-line', 'Delete user') : '')
                + '</div>' }
        ],
        language: {
            processing: 'Loading...',
            paginate: { previous: "<i class='ri-arrow-left-s-line'></i>", next: "<i class='ri-arrow-right-s-line'></i>" }
        },
        drawCallback: function () { $('.dataTables_paginate > .pagination').addClass('pagination-rounded'); }
    });

    let openedId = null;
    $('#members-table').on('click', '[data-member-modal]', function () {
        const member = table.row($(this).closest('tr')).data();
        const modal = $('#' + this.dataset.memberModal);
        modal.find('.member-username').text(member.username);
        modal.find('[name="user_id"]').val(member.id);

        if (this.dataset.memberModal === 'statusModal') {
            $('#memberStatus').val(member.status);
            $('#memberRole').val(member.role);
        } else if (this.dataset.memberModal === 'viewModal') {
            openedId = member.id;
            $('#viewModalBody').text('Loading...');
            $.get(api, { action: 'detail', id: member.id })
                .done(html => { if (openedId === member.id) $('#viewModalBody').html(html); })
                .fail(() => { if (openedId === member.id) $('#viewModalBody').text('Could not load the details. Please try again.'); });
        }
        bootstrap.Modal.getOrCreateInstance(modal[0]).show();
    });
});
</script>
