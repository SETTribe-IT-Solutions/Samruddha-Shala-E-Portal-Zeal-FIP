												<option value="CEO">CEO</option>
											</select>
										</div>
									<?php endif; ?>
									<?php if ($hasName): ?>
										<div class="col-md-6 mb-3">
											<label class="form-label fw-semibold" for="name" data-i18n="lblFullName">Full Name</label>
											<input type="text" id="name" name="name" class="form-control" placeholder="Enter full name" required>
										</div>
									<?php endif; ?>
								</div>
								<div class="row">
									<div class="col-md-6 mb-3">
										<label class="form-label fw-semibold" for="username" data-i18n="lblUsername">Username</label>
										<input type="text" id="username" name="username" class="form-control" placeholder="Enter username" required>
									</div>
									<div class="col-md-6 mb-3">
										<label class="form-label fw-semibold" for="password" data-i18n="lblPassword">Password</label>
										<input type="text" id="password" name="password" class="form-control" placeholder="Enter password" required>
									</div>
								</div>
								<?php if ($hasIsActive): ?>
									<div class="mb-3">
										<div class="form-check d-flex align-items-center gap-2">
											<input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
											<label class="form-check-label fw-semibold" for="is_active" data-i18n="lblActive">Active</label>
										</div>
									</div>
								<?php endif; ?>
								<div class="create-user-actions mt-3">
									<button type="submit" name="create_user" class="btn btn-admin py-2 px-4" <?php echo $isAdmin ? '' : 'disabled'; ?> data-i18n="btnCreateAccount" style="background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%); border: none;">
										<i class="fa-solid fa-user-plus me-2"></i>Create User
									</button>
								</div>
							</form>
						</div>
					</div>

					<div class="card admin-card mb-4 shadow-sm border-0">
						<div class="card-header d-flex justify-content-between align-items-center" style="cursor: pointer; background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%);" data-bs-toggle="collapse" data-bs-target="#usersTableCollapse" aria-expanded="false" aria-controls="usersTableCollapse">
							<div class="d-flex align-items-center gap-2">
								<h5 class="mb-0 text-white" data-i18n="lblUsersList"><i class="fa-solid fa-users me-2"></i>Users Master Table</h5>
								<span class="badge bg-white text-dark" style="font-weight: bold;"><?php echo count($userRows); ?> <span data-i18n="usersCountLabel">users</span></span>
							</div>
							<div class="text-white">
								<i class="fa-solid fa-chevron-down collapse-icon" id="collapseArrow"></i>
							</div>
						</div>
						<div class="collapse" id="usersTableCollapse">
							<div class="card-body p-0">
							<div class="table-responsive">
								<table class="table table-hover mb-0 align-middle">
									<thead>
										<tr>
											<?php foreach ($displayColumns as $column): ?>
												<?php
												$i18nKey = '';
												if ($column === 'id') $i18nKey = 'thUserId';
												elseif ($column === 'username') $i18nKey = 'lblUsername';
												elseif ($column === 'name') $i18nKey = 'lblFullName';
												elseif ($column === 'role') $i18nKey = 'lblRole';
												elseif ($column === 'school_name') $i18nKey = 'lblSchoolName';
												elseif ($column === 'is_active') $i18nKey = 'thStatus';
												?>
												<th>
													<?php if ($i18nKey): ?>
														<span data-i18n="<?php echo $i18nKey; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $column))); ?></span>
													<?php else: ?>
														<?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $column))); ?>
													<?php endif; ?>
												</th>
											<?php endforeach; ?>
											<th style="text-align: center;" data-i18n="thActions">Actions</th>
										</tr>
									</thead>
									<tbody>
										<?php if (empty($userRows)): ?>
											<tr>
												<td colspan="<?php echo count($displayColumns) + 1; ?>" class="text-center py-4 text-muted" data-i18n="lblNoUsersFound">
													No users found.
												</td>
											</tr>
										<?php else: ?>
											<?php foreach ($userRows as $userRow): ?>
												<tr data-id="<?php echo $userRow['id']; ?>"
													data-role="<?php echo htmlspecialchars($userRow['role'] ?? ''); ?>"
													data-name="<?php echo htmlspecialchars($userRow['name'] ?? ''); ?>"
													data-username="<?php echo htmlspecialchars($userRow['username'] ?? ''); ?>"
													data-password="<?php echo htmlspecialchars($userRow['password'] ?? ''); ?>"
													data-is-active="<?php echo htmlspecialchars($userRow['is_active'] ?? '0'); ?>"
													data-email="<?php echo htmlspecialchars($userRow['email'] ?? ''); ?>">
													<?php foreach ($displayColumns as $column): ?>
														<?php $cellValue = $userRow[$column] ?? ''; ?>
														<td>
															<?php if ($column === 'password'): ?>
																<span class="text-muted">********</span>
															<?php elseif ($column === 'is_active'): ?>
																<?php if ((string) $cellValue === '1'): ?>
																	<span class="status-pill status-active">Active</span>
																<?php else: ?>
																	<span class="status-pill status-inactive">Inactive</span>
																<?php endif; ?>
															<?php else: ?>
																<?php echo htmlspecialchars((string) $cellValue); ?>
															<?php endif; ?>
														</td>
													<?php endforeach; ?>
													<td class="text-center actions-cell">
														<div class="action-buttons">
								<button type="button" class="btn btn-sm btn-outline-primary edit-user-btn" title="Edit" aria-label="Edit user">
									<i class="fa-solid fa-pen"></i>
									<span class="d-none d-md-inline ms-1">Edit</span>
								</button>
														<button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDeleteUser(<?php echo $userRow['id']; ?>)" title="Delete" aria-label="Delete user">
								<i class="fa-solid fa-trash"></i>
								<span class="d-none d-md-inline ms-1">Delete</span>
							</button>
													</td>
												</tr>
											<?php endforeach; ?>
										<?php endif; ?>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
				</div>
			</div>

			<div class="shell-fixed-footer">
				<?php include '../include/website_footer.php'; ?>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script>
	function toggleSidebar() {
		const sidebar = document.getElementById('sidebar');
		if (sidebar) {
			sidebar.classList.toggle('active');
		}
	}
	// SweetAlert Delete Confirmation
	function confirmDeleteUser(id) {
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				title: 'Are you sure?',
				text: 'Do you really want to delete this user account?',
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				cancelButtonColor: '#3085d6',
				confirmButtonText: 'Yes, delete it!',
				cancelButtonText: 'Cancel'
			}).then((result) => {
				if (result.isConfirmed) {
					window.location.href = 'create_user.php?delete_user_id=' + id;
				}
			});
		} else {
			if (confirm('Do you really want to delete this user account?')) {
				window.location.href = 'create_user.php?delete_user_id=' + id;
			}
		}
	}
	document.addEventListener('DOMContentLoaded', function() {
		// Server-side errors popup
		<?php if (!empty($errors)): ?>
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				title: 'Validation Error',
				html: '<ul class="text-start mb-0"><?php foreach ($errors as $error): ?><li><?php echo addslashes(htmlspecialchars($error)); ?></li><?php endforeach; ?></ul>',
				icon: 'error',
				confirmButtonText: 'OK',
				confirmButtonColor: '#7f2ab3'
			});
		}
		<?php endif; ?>

		// Server-side success popup
		<?php if (!empty($success)): ?>
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				title: 'Success',
				text: '<?php echo addslashes(htmlspecialchars($success)); ?>',
				icon: 'success',
				confirmButtonText: 'OK',
				confirmButtonColor: '#7f2ab3'
			});
		}
		<?php endif; ?>

		// Form submit validation
		const form = document.querySelector('.create-user-form');
		if (form) {
			form.addEventListener('submit', function(event) {
				const roleEl = document.getElementById('role');
				const nameEl = document.getElementById('name');
				const usernameEl = document.getElementById('username');
				const passwordEl = document.getElementById('password');
				
				let errs = [];
				
				if (roleEl && !roleEl.value) {
					errs.push("Please select a role.");
				}
				if (nameEl && !nameEl.value.trim()) {
					errs.push("Full name is required.");
				}
				if (usernameEl) {
					const username = usernameEl.value.trim();
					if (!username) {
						errs.push("Username is required.");
					} else if (/^\d/.test(username)) {
						errs.push("Username should not start with a number.");
					}
				}
				if (passwordEl && !passwordEl.value.trim()) {
					errs.push("Password is required.");
				}
				
				if (errs.length > 0) {
					event.preventDefault();
					if (typeof Swal !== 'undefined') {
						Swal.fire({
							title: 'Validation Error',
							html: '<ul class="text-start mb-0">' + errs.map(e => '<li>' + e + '</li>').join('') + '</ul>',
							icon: 'error',
							confirmButtonText: 'OK',
							confirmButtonColor: '#7f2ab3'
						});
					} else {
						alert(errs.join('\n'));
					}
				}
			});
		}
		// Edit User Trigger
		document.querySelectorAll('.edit-user-btn').forEach(function(btn) {
			btn.addEventListener('click', function() {
				const row = this.closest('tr');
				document.getElementById('edit_id').value = row.dataset.id;
				if (document.getElementById('edit_role')) {
					document.getElementById('edit_role').value = row.dataset.role;
				}
				if (document.getElementById('edit_name')) {
					document.getElementById('edit_name').value = row.dataset.name;
				}
				document.getElementById('edit_username').value = row.dataset.username;
				document.getElementById('edit_password').value = row.dataset.password;
				if (document.getElementById('edit_email')) {
					document.getElementById('edit_email').value = row.dataset.email;
				}
				if (document.getElementById('edit_is_active')) {
					document.getElementById('edit_is_active').checked = (row.dataset.isActive === '1');
				}

				const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
				editModal.show();
			});
		});

		// Back to Top functionality
		const contentDiv = document.getElementById('content');
		const backToTopBtn = document.getElementById('backToTopBtn');
		if (contentDiv && backToTopBtn) {
			contentDiv.addEventListener('scroll', function() {
				if (contentDiv.scrollTop > 300) {
					backToTopBtn.style.display = 'flex';
				} else {
					backToTopBtn.style.display = 'none';
				}
			});
			backToTopBtn.addEventListener('click', function() {
				contentDiv.scrollTo({
					top: 0,
					behavior: 'smooth'
				});
			});
		}
	});
	</script>

	<!-- Edit User Modal -->
	<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
				<div class="modal-header text-white" style="background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%); border-top-left-radius: 20px; border-top-right-radius: 20px;">
					<h5 class="modal-title fw-bold" id="editUserModalLabel"><i class="fa-solid fa-user-pen me-2"></i>Edit User Account</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<form method="POST" action="create_user.php" class="create-user-form">
					<div class="modal-body p-4 bg-light">
						<input type="hidden" name="edit_id" id="edit_id">
						
						<div class="row g-3">
							<?php if ($hasRole): ?>
								<div class="col-12">
									<label class="form-label" for="edit_role">Role</label>
									<select id="edit_role" name="role" class="form-select" required>
										<option value="" selected hidden>Select</option>
										<option value="HM">HM</option>
										<option value="Sachiv">Sachiv</option>
										<option value="CEO">CEO</option>
