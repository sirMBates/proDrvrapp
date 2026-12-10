<?php

namespace Core;

class Flash {
	public static function setMsg($key, $msg, $options = []) {
		$_SESSION['flash'][$key] = [
			'message' => $msg,
			'options' => $options,
			'owner_id' => hasAuthenticatedIdentity() ? (int) $_SESSION['user_id'] : null
		];
	}

	public static function peekMsg($key) {
		$flash = $_SESSION['flash'][$key] ?? null;

		if ($flash === null) {
			return null;
		}

		// Reject malformed or legacy flash messages.
		if (!is_array($flash) || !array_key_exists('owner_id', $flash)) {
			unset($_SESSION['flash'][$key]);
			return null;
		}

		// Enforce authenticated message ownership.
		if ($flash['owner_id'] !== null) {
			if (!hasAuthenticatedIdentity() || $flash['owner_id'] !== (int) $_SESSION['user_id']) {
				unset($_SESSION['flash'][$key]);
				return null;
			}
		}

		return $flash;
	}

	public static function getMsg($key) {
		$flash = self::peekMsg($key);

		if ($flash === null) {
			return null;
		}

		unset($_SESSION['flash'][$key]);

		return $flash;
	}

	public static function clearAuthenticatedMessages(): void {
		foreach ($_SESSION['flash'] ?? [] as $key => $flash) {
			if (!is_array($flash) || !array_key_exists('owner_id', $flash) || $flash['owner_id'] !== null) {
				unset($_SESSION['flash'][$key]);
			}
		}

		if (empty($_SESSION['flash'])) {
			unset($_SESSION['flash']);
		}
	}
}

?>