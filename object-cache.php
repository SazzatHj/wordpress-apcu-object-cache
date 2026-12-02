<?php
/**
 * Plugin Name: WordPress APCu Object Cache Drop-in
 * Description: Lightweight, standalone APCu persistent object cache drop-in for WordPress.
 * Version: 1.0.0
 * Author: Sazzat Hj
 * License: GPL-2.0-or-later
 *
 * Place this file directly inside wp-content/object-cache.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'apcu_fetch' ) || ! filter_var( ini_get( 'apc.enabled' ), FILTER_VALIDATE_BOOLEAN ) ) {
	return;
}

if ( ! defined( 'WP_APCU_KEY_SALT' ) ) {
	define( 'WP_APCU_KEY_SALT', defined( 'WP_CACHE_KEY_SALT' ) ? WP_CACHE_KEY_SALT : DB_NAME . '_' . ( $GLOBALS['table_prefix'] ?? 'wp_' ) );
}

function wp_cache_init() {
	$GLOBALS['wp_object_cache'] = new WP_APCu_Object_Cache();
}

function wp_cache_add( $key,$data, $group = '',$expire = 0 ) {
	global $wp_object_cache;
	return $wp_object_cache->add( $key,$data, $group, (int)$expire );
}

function wp_cache_add_multiple( array $data, $group = '',$expire = 0 ) {
	global $wp_object_cache;
	return $wp_object_cache->add_multiple($data, $group, (int)$expire );
}

function wp_cache_replace( $key,$data, $group = '',$expire = 0 ) {
	global $wp_object_cache;
	return $wp_object_cache->replace( $key,$data, $group, (int)$expire );
}

function wp_cache_set( $key,$data, $group = '',$expire = 0 ) {
	global $wp_object_cache;
	return $wp_object_cache->set( $key,$data, $group, (int)$expire );
}

function wp_cache_set_multiple( array $data, $group = '',$expire = 0 ) {
	global $wp_object_cache;
	return $wp_object_cache->set_multiple($data, $group, (int)$expire );
}

function wp_cache_get( $key,$group = '', $force = false, &$found = null ) {
	global $wp_object_cache;
	return $wp_object_cache->get( $key,$group, $force,$found );
}

function wp_cache_get_multiple( $keys, $group = '',$force = false ) {
	global $wp_object_cache;
	return $wp_object_cache->get_multiple($keys, $group,$force );
}

function wp_cache_delete( $key,$group = '' ) {
	global $wp_object_cache;
	return $wp_object_cache->delete( $key,$group );
}

function wp_cache_delete_multiple( array $keys,$group = '' ) {
	global $wp_object_cache;
	return $wp_object_cache->delete_multiple( $keys,$group );
}

function wp_cache_incr( $key, $offset = 1,$group = '' ) {
	global $wp_object_cache;
	return $wp_object_cache->incr($key, $offset,$group );
}

function wp_cache_decr( $key, $offset = 1,$group = '' ) {
	global $wp_object_cache;
	return $wp_object_cache->decr($key, $offset,$group );
}

function wp_cache_flush() {
	global $wp_object_cache;
	return $wp_object_cache->flush();
}

function wp_cache_flush_runtime() {
	global $wp_object_cache;
	return $wp_object_cache->flush_runtime();
}

function wp_cache_flush_group( $group ) {
	global $wp_object_cache;
	return $wp_object_cache->flush_group($group );
}

function wp_cache_supports( $feature ) {
	switch ( $feature ) {
		case 'add_multiple':
		case 'set_multiple':
		case 'get_multiple':
		case 'delete_multiple':
		case 'flush_runtime':
		case 'flush_group':
			return true;
		default:
			return false;
	}
}

function wp_cache_close() {
	return true;
}

function wp_cache_add_global_groups( $groups ) {
	global $wp_object_cache;
	$wp_object_cache->add_global_groups($groups );
}

function wp_cache_add_non_persistent_groups( $groups ) {
	global $wp_object_cache;
	$wp_object_cache->add_non_persistent_groups($groups );
}

function wp_cache_switch_to_blog( $blog_id ) {
	global $wp_object_cache;
	$wp_object_cache->switch_to_blog($blog_id );
}

class WP_APCu_Object_Cache {
	private $cache = array();
	private $global_groups = array();
	private $non_persistent_groups = array();
	private $blog_prefix = '';
	private $multisite = false;
	private $salt = '';

	public function __construct() {
		$this->multisite   = is_multisite();
		$this->blog_prefix =$this->multisite ? get_current_blog_id() . ':' : '';
		$this->salt        = WP_APCU_KEY_SALT . ':';
	}

	private function build_key( $key,$group = 'default' ) {
		if ( empty( $group ) ) {$group = 'default';
		}
		$prefix = isset($this->global_groups[ $group ] ) ? '' :$this->blog_prefix;
		return $this->salt .$prefix . $group . ':' .$key;
	}

	private function is_non_persistent( $group ) {
		if ( empty( $group ) ) {$group = 'default';
		}
		return isset( $this->non_persistent_groups[$group ] );
	}

	public function add( $key,$data, $group = 'default',$expire = 0 ) {
		if ( wp_suspend_cache_addition() ) {
			return false;
		}
		$derived_key =$this->build_key( $key,$group );
		if ( is_object( $data ) ) {
			$data = clone$data;
		}
		if ( $this->is_non_persistent($group ) ) {
			if ( isset( $this->cache[ $derived_key ] ) ) {
				return false;
			}$this->cache[ $derived_key ] =$data;
			return true;
		}
		if ( apcu_add( $derived_key,$data, $expire ) ) {$this->cache[ $derived_key ] =$data;
			return true;
		}
		return false;
	}

	public function add_multiple( array $data,$group = 'default', $expire = 0 ) {$values = array();
		foreach ( $data as$key => $value ) {$values[ $key ] =$this->add( $key,$value, $group,$expire );
		}
		return $values;
	}

	public function replace( $key,$data, $group = 'default',$expire = 0 ) {
		$derived_key =$this->build_key( $key,$group );
		if ( is_object( $data ) ) {
			$data = clone$data;
		}
		if ( $this->is_non_persistent($group ) ) {
			if ( ! isset( $this->cache[ $derived_key ] ) ) {
				return false;
			}$this->cache[ $derived_key ] =$data;
			return true;
		}
		if ( ! apcu_exists( $derived_key ) ) {
			return false;
		}
		if ( apcu_store( $derived_key,$data, $expire ) ) {$this->cache[ $derived_key ] =$data;
			return true;
		}
		return false;
	}

	public function set( $key,$data, $group = 'default',$expire = 0 ) {
		$derived_key =$this->build_key( $key,$group );
		if ( is_object( $data ) ) {
			$data = clone$data;
		}
		$this->cache[ $derived_key ] =$data;
		if ( $this->is_non_persistent($group ) ) {
			return true;
		}
		return apcu_store( $derived_key, $data,$expire );
	}

	public function set_multiple( array $data,$group = 'default', $expire = 0 ) {$values = array();
		foreach ( $data as$key => $value ) {$values[ $key ] =$this->set( $key,$value, $group,$expire );
		}
		return $values;
	}

	public function get( $key,$group = 'default', $force = false, &$found = null ) {
		$derived_key =$this->build_key( $key,$group );
		if ( ! $force && array_key_exists($derived_key, $this->cache ) ) {$found = true;
			return is_object( $this->cache[$derived_key ] ) ? clone $this->cache[$derived_key ] : $this->cache[$derived_key ];
		}
		if ( $this->is_non_persistent( $group ) ) {$found = false;
			return false;
		}
		$value = apcu_fetch( $derived_key,$success );
		if ( $success ) {$found = true;
			$this->cache[ $derived_key ] =$value;
			return is_object( $value ) ? clone $value :$value;
		}
		$found = false;
		return false;
	}

	public function get_multiple( $keys,$group = 'default', $force = false ) {$values = array();
		foreach ( $keys as$key ) {
			$values[$key ] = $this->get($key, $group,$force );
		}
		return $values;
	}

	public function delete( $key,$group = 'default' ) {
		$derived_key =$this->build_key( $key,$group );
		unset( $this->cache[$derived_key ] );
		if ( $this->is_non_persistent($group ) ) {
			return true;
		}
		return apcu_delete( $derived_key );
	}

	public function delete_multiple( array $keys, $group = 'default' ) {$values = array();
		foreach ( $keys as $key ) {$values[ $key ] =$this->delete( $key,$group );
		}
		return $values;
	}

	public function incr( $key, $offset = 1,$group = 'default' ) {
		$derived_key =$this->build_key( $key,$group );
		if ( $this->is_non_persistent($group ) ) {
			if ( ! isset( $this->cache[ $derived_key ] ) \vert{}\vert{} ! is_numeric( $this->cache[ $derived_key ] ) ) { 			return false; 		}$this->cache[ $derived_key ] += (int)$offset;
			if ( $this->cache[$derived_key ] < 0 ) {
				$this->cache[$derived_key ] = 0;
			}
			return $this->cache[$derived_key ];
		}
		$value = apcu_inc($derived_key, (int) $offset,$success );
		if ( $success ) {
			if ( $value < 0 ) {$value = 0;
				apcu_store( $derived_key, 0 ); 		}$this->cache[ $derived_key ] =$value;
			return $value;
		}
		return false;
	}

	public function decr( $key, $offset = 1,$group = 'default' ) {
		return $this->incr($key, -(int) $offset,$group );
	}

	public function flush() {
		$this->cache = array();
		if ( class_exists( 'APCUIterator' ) ) {
			$iterator = new APCUIterator( '/^' . preg_quote( $this->salt, '/' ) . '/' );
			return apcu_delete( $iterator );
		}
		return apcu_clear_cache();
	}

	public function flush_runtime() {
		$this->cache = array();
		return true;
	}

	public function flush_group( $group ) {
		if ( empty( $group ) ) {$group = 'default';
		}
		$prefix       = isset($this->global_groups[ $group ] ) ? '' :$this->blog_prefix;
		$group_prefix =$this->salt . $prefix .$group . ':';

		foreach ( array_keys( $this->cache ) as$derived_key ) {
			if ( 0 === strpos( $derived_key,$group_prefix ) ) {
				unset( $this->cache[$derived_key ] );
			}
		}

		if ( $this->is_non_persistent($group ) ) {
			return true;
		}

		if ( class_exists( 'APCUIterator' ) ) {
			$iterator = new APCUIterator( '/^' . preg_quote( $group_prefix, '/' ) . '/' );
			return apcu_delete( $iterator );
		}
		return false;
	}

	public function add_global_groups( $groups ) {
		$groups = (array)$groups;
		foreach ( $groups as$group ) {
			$this->global_groups[$group ] = true;
		}
	}

	public function add_non_persistent_groups( $groups ) {
		$groups = (array)$groups;
		foreach ( $groups as$group ) {
			$this->non_persistent_groups[$group ] = true;
		}
	}

	public function switch_to_blog( $blog_id ) {
		if ( $this->multisite ) {
			$this->blog_prefix = (int)$blog_id . ':';
		}
	}
}
