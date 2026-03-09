<?php
/**
 * Plugin Name: USM Notes
 * Description: Un plugin simplu pentru gestionarea notitelor studentilor USM.
 * Version:     1.0.0
 * Author:      Grozav Nichita
 */

// Previne accesul direct la fisier pentru securitate
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}



/**
 * Înregistrarea Custom Post Type pentru Notițe
 */
function usm_register_notes_cpt() {

    $labels = array(
        'name'                  => _x( 'Notițe', 'Post Type General Name', 'usm-notes' ),
        'singular_name'         => _x( 'Notiță', 'Post Type Singular Name', 'usm-notes' ),
        'menu_name'             => __( 'Notițe USM', 'usm-notes' ),
        'name_admin_bar'        => __( 'Notiță', 'usm-notes' ),
        'add_new'               => __( 'Adaugă Notiță Nouă', 'usm-notes' ),
        'add_new_item'          => __( 'Adaugă Notiță Nouă', 'usm-notes' ),
        'new_item'              => __( 'Notiță Nouă', 'usm-notes' ),
        'edit_item'             => __( 'Editează Notița', 'usm-notes' ),
        'view_item'             => __( 'Vezi Notița', 'usm-notes' ),
        'all_items'             => __( 'Toate Notițele', 'usm-notes' ),
        'search_items'          => __( 'Caută Notițe', 'usm-notes' ),
        'not_found'             => __( 'Nu s-au găsit notițe.', 'usm-notes' ),
    );

    $args = array(
        'label'               => __( 'Notițe', 'usm-notes' ),
        'labels'              => $labels,
        'supports'            => array( 'title', 'editor', 'author', 'thumbnail' ), // Suport cerut
        'public'              => true, // Vizibil în admin și pe site
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_position'       => 5,
        'menu_icon'           => 'dashicons-welcome-write-blog', // Pictogramă sugestivă
        'show_in_nav_menus'   => true,
        'has_archive'         => true, // Pagină de arhivă activă
        'exclude_from_search' => false,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true, // Activează editorul Gutenberg
    );

    register_post_type( 'usm_notes', $args );
}

// Înregistrarea funcției la hook-ul init
add_action( 'init', 'usm_register_notes_cpt', 0 );



/**
 * Înregistrarea Taxonomiei Personalizate: Prioritate
 */
function usm_register_priority_taxonomy() {

    $labels = array(
        'name'              => _x( 'Priorități', 'taxonomy general name', 'usm-notes' ),
        'singular_name'     => _x( 'Prioritate', 'taxonomy singular name', 'usm-notes' ),
        'search_items'      => __( 'Caută Priorități', 'usm-notes' ),
        'all_items'         => __( 'Toate Prioritățile', 'usm-notes' ),
        'parent_item'       => __( 'Prioritate Părinte', 'usm-notes' ),
        'parent_item_colon' => __( 'Prioritate Părinte:', 'usm-notes' ),
        'edit_item'         => __( 'Editează Prioritatea', 'usm-notes' ),
        'update_item'       => __( 'Actualizează Prioritatea', 'usm-notes' ),
        'add_new_item'      => __( 'Adaugă Prioritate Nouă', 'usm-notes' ),
        'new_item_name'     => __( 'Nume Prioritate Nouă', 'usm-notes' ),
        'menu_name'         => __( 'Priorități', 'usm-notes' ),
    );

    $args = array(
        'hierarchical'      => true, // Se comportă ca categoriile (permite sub-elemente)
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true, // Foarte util: afișează coloana în lista de notițe
        'query_var'         => true,
        'rewrite'           => array( 'slug' => 'priority' ),
        'show_in_rest'      => true, // Necesar pentru editorul Gutenberg
    );

    // Legăm taxonomia de CPT-ul 'usm_notes'
    register_taxonomy( 'priority', array( 'usm_notes' ), $args );
}

// Înregistrarea la hook-ul init
add_action( 'init', 'usm_register_priority_taxonomy', 0 );



/**
 * 1. Adăugarea Metabox-ului în editor
 */
function usm_add_reminder_metabox() {
    add_meta_box(
        'usm_reminder_date_box',          // ID-ul metabox-ului
        'Detalii Reamintire',             // Titlul vizibil
        'usm_reminder_metabox_html',      // Funcția care afișează HTML-ul
        'usm_notes',                      // CPT-ul unde apare
        'side',                           // Poziția (în lateral)
        'default'                         // Prioritatea
    );
}
add_action( 'add_meta_boxes', 'usm_add_reminder_metabox' );

/**
 * 2. HTML-ul pentru câmpul de dată
 */
function usm_reminder_metabox_html( $post ) {
    // Recuperăm valoarea salvată anterior
    $value = get_post_meta( $post->ID, '_usm_reminder_date', true );
    
    // Nonce pentru securitate
    wp_nonce_field( 'usm_save_reminder_date', 'usm_reminder_nonce' );

    echo '<label for="usm_reminder_date">Dată Reamintire (Obligatoriu):</label>';
    echo '<input type="date" id="usm_reminder_date" name="usm_reminder_date" value="' . esc_attr( $value ) . '" style="width:100%;" required min="' . date('Y-m-d') . '">';
    echo '<p class="description">Selectează o dată viitoare pentru această notiță.</p>';
}

/**
 * 3. Salvarea datelor cu validare și Nonce
 */
function usm_save_reminder_meta( $post_id ) {
    // Verificăm Nonce-ul
    if ( ! isset( $_POST['usm_reminder_nonce'] ) || ! wp_verify_nonce( $_POST['usm_reminder_nonce'], 'usm_save_reminder_date' ) ) {
        return;
    }

    // Verificăm permisiunile utilizatorului
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // Dacă este o salvare automată, nu facem nimic
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // Validare: Câmpul este obligatoriu și nu trebuie să fie în trecut
    if ( isset( $_POST['usm_reminder_date'] ) ) {
        $date = sanitize_text_field( $_POST['usm_reminder_date'] );
        $today = date('Y-m-d');

        if ( empty($date) || $date < $today ) {
            // Setăm un transient pentru a afișa eroarea după redirect
            set_transient( 'usm_error_msg', 'Data de reamintire nu poate fi goală sau în trecut!', 30 );
            return;
        }

        update_post_meta( $post_id, '_usm_reminder_date', $date );
    }
}
add_action( 'save_post', 'usm_save_reminder_meta' );

/**
 * 4. Adăugarea coloanei în tabelul admin
 */
function usm_set_notes_columns($columns) {
    $columns['reminder_date'] = 'Dată Reamintire';
    return $columns;
}
add_filter( 'manage_usm_notes_posts_columns', 'usm_set_notes_columns' );

/**
 * 5. Popularea coloanei cu datele din baza de date
 */
function usm_fill_notes_columns( $column, $post_id ) {
    if ( $column === 'reminder_date' ) {
        $date = get_post_meta( $post_id, '_usm_reminder_date', true );
        echo !empty($date) ? esc_html($date) : '<span style="color:red;">Nesetată</span>';
    }
}
add_action( 'manage_usm_notes_posts_custom_column' , 'usm_fill_notes_columns', 10, 2 );



/**
 * Procesarea shortcode-ului [usm_notes]
 */
function usm_notes_shortcode_handler( $atts ) {
    // Definirea atributelor implicite
    $atts = shortcode_atts( array(
        'priority'    => '',
        'before_date' => '',
    ), $atts, 'usm_notes' );

    // Pregătirea interogării (WP_Query)
    $args = array(
        'post_type'      => 'usm_notes',
        'posts_per_page' => -1, // Afișăm toate notițele găsite
        'post_status'    => 'publish',
    );

    // Filtrare după Prioritate (Taxonomie)
    if ( ! empty( $atts['priority'] ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'priority',
                'field'    => 'slug',
                'terms'    => $atts['priority'],
            ),
        );
    }

    // Filtrare după Data de Reamintire (Meta Query)
    if ( ! empty( $atts['before_date'] ) ) {
        $args['meta_query'] = array(
            array(
                'key'     => '_usm_reminder_date',
                'value'   => $atts['before_date'],
                'compare' => '<=',
                'type'    => 'DATE',
            ),
        );
    }

    $query = new WP_Query( $args );
    $output = '<div class="usm-notes-list">';

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $priority_terms = get_the_terms( get_the_ID(), 'priority' );
            $priority_name = ( $priority_terms && ! is_wp_error( $priority_terms ) ) ? $priority_terms[0]->name : 'Nespecificat';
            $reminder_date = get_post_meta( get_the_ID(), '_usm_reminder_date', true );

            $output .= '<div class="usm-note-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 5px;">';
            $output .= '<h3>' . get_the_title() . '</h3>';
            $output .= '<p>' . wp_trim_words( get_the_content(), 20 ) . '</p>';
            $output .= '<div class="usm-note-meta" style="font-size: 0.9em; color: #666;">';
            $output .= '<strong>Prioritate:</strong> ' . esc_html( $priority_name ) . ' | ';
            $output .= '<strong>Reamintire:</strong> ' . ( $reminder_date ? esc_html( $reminder_date ) : 'Nespecificată' );
            $output .= '</div>';
            $output .= '</div>';
        }
        wp_reset_postdata();
    } else {
        $output .= '<p>Nu există notițe cu parametrii specificați.</p>';
    }

    $output .= '</div>';
    return $output;
}
add_shortcode( 'usm_notes', 'usm_notes_shortcode_handler' );