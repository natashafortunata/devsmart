--
-- PostgreSQL database dump
--

\restrict EYHn1COk2WeMwfTz931uEmVG2U7OkObdAz4eomawh5H8aTNtnUlALPQWPCmphMJ

-- Dumped from database version 18.1
-- Dumped by pg_dump version 18.1

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: admin_fees; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.admin_fees (
    id bigint NOT NULL,
    company_id bigint NOT NULL,
    product_id bigint NOT NULL,
    min_amount numeric(15,2) DEFAULT '0'::numeric NOT NULL,
    max_amount numeric(15,2),
    fee numeric(15,2) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: admin_fees_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.admin_fees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: admin_fees_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.admin_fees_id_seq OWNED BY public.admin_fees.id;


--
-- Name: approval_positions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.approval_positions (
    id bigint NOT NULL,
    code character varying(30) NOT NULL,
    name character varying(255) NOT NULL,
    rank smallint NOT NULL,
    roles json NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: approval_positions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.approval_positions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: approval_positions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.approval_positions_id_seq OWNED BY public.approval_positions.id;


--
-- Name: approval_steps; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.approval_steps (
    id bigint NOT NULL,
    submission_id bigint NOT NULL,
    sequence smallint NOT NULL,
    role character varying(30) NOT NULL,
    sheet smallint DEFAULT '1'::smallint NOT NULL,
    is_wet_signature boolean DEFAULT false NOT NULL,
    status character varying(20) DEFAULT 'menunggu'::character varying NOT NULL,
    decided_by bigint,
    decided_at timestamp(0) without time zone,
    note text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    assigned_user_id bigint,
    assigned_title character varying(255)
);


--
-- Name: approval_steps_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.approval_steps_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: approval_steps_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.approval_steps_id_seq OWNED BY public.approval_steps.id;


--
-- Name: archive_downloads; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.archive_downloads (
    id bigint NOT NULL,
    submission_id bigint NOT NULL,
    user_id bigint NOT NULL,
    counts_for_retention boolean DEFAULT false NOT NULL,
    downloaded_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: archive_downloads_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.archive_downloads_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: archive_downloads_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.archive_downloads_id_seq OWNED BY public.archive_downloads.id;


--
-- Name: areas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.areas (
    id bigint NOT NULL,
    company_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    code character varying(10)
);


--
-- Name: areas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.areas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: areas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.areas_id_seq OWNED BY public.areas.id;


--
-- Name: audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_logs (
    id bigint NOT NULL,
    user_id bigint,
    subject_type character varying(255),
    subject_id bigint,
    action character varying(20) NOT NULL,
    old_values json,
    new_values json,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    username character varying(100),
    description character varying(255),
    method character varying(10),
    url character varying(500),
    ip_address character varying(45),
    admin_only boolean DEFAULT false NOT NULL
);


--
-- Name: audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: audit_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.audit_logs_id_seq OWNED BY public.audit_logs.id;


--
-- Name: branches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.branches (
    id bigint NOT NULL,
    company_id bigint NOT NULL,
    area_id bigint NOT NULL,
    code character varying(10) NOT NULL,
    name character varying(255) NOT NULL,
    address character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: branches_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.branches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: branches_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.branches_id_seq OWNED BY public.branches.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: collateral_categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.collateral_categories (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    requires_karat boolean DEFAULT false NOT NULL,
    sort_order smallint DEFAULT '0'::smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    is_active boolean DEFAULT true NOT NULL,
    is_precious_metal boolean DEFAULT false NOT NULL
);


--
-- Name: collateral_categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.collateral_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: collateral_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.collateral_categories_id_seq OWNED BY public.collateral_categories.id;


--
-- Name: companies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.companies (
    id bigint NOT NULL,
    code character varying(10) NOT NULL,
    name character varying(255) NOT NULL,
    address character varying(255),
    logo_path character varying(255),
    logo_color character varying(7) DEFAULT '#B08934'::character varying NOT NULL,
    director_has_access boolean DEFAULT true NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    erp_code character varying(10)
);


--
-- Name: companies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.companies_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: companies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.companies_id_seq OWNED BY public.companies.id;


--
-- Name: delegations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.delegations (
    id bigint NOT NULL,
    from_user_id bigint NOT NULL,
    to_user_id bigint NOT NULL,
    starts_on date NOT NULL,
    ends_on date NOT NULL,
    reason character varying(255),
    created_by bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: delegations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.delegations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: delegations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.delegations_id_seq OWNED BY public.delegations.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


--
-- Name: jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: loan_limits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.loan_limits (
    id bigint NOT NULL,
    company_id bigint NOT NULL,
    product_id bigint NOT NULL,
    level character varying(30) NOT NULL,
    min_amount numeric(15,2) DEFAULT '0'::numeric NOT NULL,
    max_amount numeric(15,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: loan_limits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.loan_limits_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: loan_limits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.loan_limits_id_seq OWNED BY public.loan_limits.id;


--
-- Name: ltv_limits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ltv_limits (
    id bigint NOT NULL,
    company_id bigint NOT NULL,
    collateral_category_id bigint NOT NULL,
    level character varying(30) NOT NULL,
    min_ltv numeric(6,2) DEFAULT '0'::numeric NOT NULL,
    max_ltv numeric(6,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: ltv_limits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ltv_limits_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ltv_limits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ltv_limits_id_seq OWNED BY public.ltv_limits.id;


--
-- Name: menu_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menu_permissions (
    id bigint NOT NULL,
    menu character varying(30) NOT NULL,
    role character varying(30) NOT NULL,
    access character varying(10) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: menu_permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.menu_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: menu_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.menu_permissions_id_seq OWNED BY public.menu_permissions.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.notifications (
    id uuid NOT NULL,
    type character varying(255) NOT NULL,
    notifiable_type character varying(255) NOT NULL,
    notifiable_id bigint NOT NULL,
    data text NOT NULL,
    read_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: products; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.products (
    id bigint NOT NULL,
    code character varying(20) NOT NULL,
    name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    is_active boolean DEFAULT true NOT NULL
);


--
-- Name: products_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.products_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: products_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.products_id_seq OWNED BY public.products.id;


--
-- Name: rate_limits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rate_limits (
    id bigint NOT NULL,
    company_id bigint NOT NULL,
    product_id bigint NOT NULL,
    level character varying(30) NOT NULL,
    min_rate numeric(5,2) NOT NULL,
    max_rate numeric(5,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: rate_limits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rate_limits_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rate_limits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rate_limits_id_seq OWNED BY public.rate_limits.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


--
-- Name: signatures; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.signatures (
    id bigint NOT NULL,
    submission_id bigint NOT NULL,
    approval_step_id bigint,
    user_id bigint NOT NULL,
    action character varying(20) NOT NULL,
    signer_name character varying(255) NOT NULL,
    signer_position character varying(255) NOT NULL,
    image_path character varying(255) NOT NULL,
    verification_code character varying(40) NOT NULL,
    signed_at timestamp(0) without time zone NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: signatures_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.signatures_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: signatures_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.signatures_id_seq OWNED BY public.signatures.id;


--
-- Name: stle_values; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stle_values (
    id bigint NOT NULL,
    company_id bigint NOT NULL,
    value numeric(15,2) NOT NULL,
    effective_from date NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: stle_values_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stle_values_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stle_values_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stle_values_id_seq OWNED BY public.stle_values.id;


--
-- Name: submission_active_loans; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.submission_active_loans (
    id bigint NOT NULL,
    submission_id bigint NOT NULL,
    disbursed_on date NOT NULL,
    sbg_number character varying(50) NOT NULL,
    amount numeric(15,2) NOT NULL,
    sort_order smallint DEFAULT '1'::smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: submission_active_loans_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.submission_active_loans_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: submission_active_loans_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.submission_active_loans_id_seq OWNED BY public.submission_active_loans.id;


--
-- Name: submission_attachments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.submission_attachments (
    id bigint NOT NULL,
    submission_id bigint NOT NULL,
    type character varying(30) NOT NULL,
    path character varying(255) NOT NULL,
    original_name character varying(255) NOT NULL,
    mime character varying(100) NOT NULL,
    size integer NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: submission_attachments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.submission_attachments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: submission_attachments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.submission_attachments_id_seq OWNED BY public.submission_attachments.id;


--
-- Name: submission_collaterals; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.submission_collaterals (
    id bigint NOT NULL,
    submission_id bigint NOT NULL,
    collateral_category_id bigint NOT NULL,
    description character varying(500) NOT NULL,
    karat smallint,
    appraisal numeric(15,2),
    sort_order smallint DEFAULT '1'::smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    max_karat smallint DEFAULT '24'::smallint NOT NULL,
    net_weight numeric(10,2),
    quantity smallint DEFAULT '1'::smallint NOT NULL,
    unit character varying(20) DEFAULT 'pcs'::character varying NOT NULL,
    gross_weight numeric(10,2)
);


--
-- Name: submission_collaterals_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.submission_collaterals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: submission_collaterals_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.submission_collaterals_id_seq OWNED BY public.submission_collaterals.id;


--
-- Name: submission_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.submission_logs (
    id bigint NOT NULL,
    submission_id bigint NOT NULL,
    user_id bigint,
    action character varying(40) NOT NULL,
    note text,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: submission_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.submission_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: submission_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.submission_logs_id_seq OWNED BY public.submission_logs.id;


--
-- Name: submissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.submissions (
    id bigint NOT NULL,
    number character varying(255),
    company_id bigint NOT NULL,
    branch_id bigint NOT NULL,
    created_by bigint NOT NULL,
    submitted_by bigint,
    status character varying(30) DEFAULT 'draf'::character varying NOT NULL,
    current_sequence smallint,
    deviation_types json NOT NULL,
    transaction_type character varying(20) NOT NULL,
    product_id bigint NOT NULL,
    customer_name character varying(255) NOT NULL,
    customer_address character varying(255),
    disbursement numeric(15,2) NOT NULL,
    total_outstanding numeric(15,2),
    appraisal numeric(15,2),
    stle numeric(15,2),
    loan_limit_normal numeric(15,2),
    ltv_normal numeric(6,2),
    ltv_requested numeric(6,2),
    rate_normal numeric(5,2),
    rate_requested numeric(5,2),
    existing_facility json,
    reasons json NOT NULL,
    route_level character varying(30),
    requires_wet_signature boolean DEFAULT false NOT NULL,
    wet_signature_path character varying(255),
    wet_signature_uploaded_by bigint,
    wet_signature_uploaded_at timestamp(0) without time zone,
    sbg_number character varying(255),
    sbg_updated_by bigint,
    sbg_updated_at timestamp(0) without time zone,
    submitted_at timestamp(0) without time zone,
    finished_at timestamp(0) without time zone,
    final_pdf_path character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    archive_reminded_at timestamp(0) without time zone,
    admin_fee_normal numeric(15,2),
    admin_fee_requested numeric(15,2)
);


--
-- Name: submissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.submissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: submissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.submissions_id_seq OWNED BY public.submissions.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    password character varying(255) NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    username character varying(255) NOT NULL,
    role character varying(30) NOT NULL,
    "position" character varying(255),
    company_id bigint,
    area_id bigint,
    branch_id bigint,
    is_alternate boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    failed_attempts smallint DEFAULT '0'::smallint NOT NULL,
    locked_at timestamp(0) without time zone,
    secondary_role character varying(30),
    secondary_position character varying(255),
    signature_path character varying(255),
    must_change_password boolean DEFAULT false NOT NULL,
    password_changed_at timestamp(0) without time zone,
    signing_order smallint
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: admin_fees id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin_fees ALTER COLUMN id SET DEFAULT nextval('public.admin_fees_id_seq'::regclass);


--
-- Name: approval_positions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_positions ALTER COLUMN id SET DEFAULT nextval('public.approval_positions_id_seq'::regclass);


--
-- Name: approval_steps id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_steps ALTER COLUMN id SET DEFAULT nextval('public.approval_steps_id_seq'::regclass);


--
-- Name: archive_downloads id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.archive_downloads ALTER COLUMN id SET DEFAULT nextval('public.archive_downloads_id_seq'::regclass);


--
-- Name: areas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas ALTER COLUMN id SET DEFAULT nextval('public.areas_id_seq'::regclass);


--
-- Name: audit_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs ALTER COLUMN id SET DEFAULT nextval('public.audit_logs_id_seq'::regclass);


--
-- Name: branches id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches ALTER COLUMN id SET DEFAULT nextval('public.branches_id_seq'::regclass);


--
-- Name: collateral_categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.collateral_categories ALTER COLUMN id SET DEFAULT nextval('public.collateral_categories_id_seq'::regclass);


--
-- Name: companies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies ALTER COLUMN id SET DEFAULT nextval('public.companies_id_seq'::regclass);


--
-- Name: delegations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delegations ALTER COLUMN id SET DEFAULT nextval('public.delegations_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: loan_limits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.loan_limits ALTER COLUMN id SET DEFAULT nextval('public.loan_limits_id_seq'::regclass);


--
-- Name: ltv_limits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ltv_limits ALTER COLUMN id SET DEFAULT nextval('public.ltv_limits_id_seq'::regclass);


--
-- Name: menu_permissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_permissions ALTER COLUMN id SET DEFAULT nextval('public.menu_permissions_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: products id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.products ALTER COLUMN id SET DEFAULT nextval('public.products_id_seq'::regclass);


--
-- Name: rate_limits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rate_limits ALTER COLUMN id SET DEFAULT nextval('public.rate_limits_id_seq'::regclass);


--
-- Name: signatures id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.signatures ALTER COLUMN id SET DEFAULT nextval('public.signatures_id_seq'::regclass);


--
-- Name: stle_values id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stle_values ALTER COLUMN id SET DEFAULT nextval('public.stle_values_id_seq'::regclass);


--
-- Name: submission_active_loans id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_active_loans ALTER COLUMN id SET DEFAULT nextval('public.submission_active_loans_id_seq'::regclass);


--
-- Name: submission_attachments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_attachments ALTER COLUMN id SET DEFAULT nextval('public.submission_attachments_id_seq'::regclass);


--
-- Name: submission_collaterals id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_collaterals ALTER COLUMN id SET DEFAULT nextval('public.submission_collaterals_id_seq'::regclass);


--
-- Name: submission_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_logs ALTER COLUMN id SET DEFAULT nextval('public.submission_logs_id_seq'::regclass);


--
-- Name: submissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions ALTER COLUMN id SET DEFAULT nextval('public.submissions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: admin_fees; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.admin_fees (id, company_id, product_id, min_amount, max_amount, fee, created_at, updated_at) FROM stdin;
1	3	1	0.00	500000.00	0.00	2026-11-19 11:02:59	2026-11-19 11:02:59
2	3	1	500001.00	1000000.00	10000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
3	3	1	1000001.00	2500000.00	25000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
4	3	1	2500001.00	5000000.00	40000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
5	3	1	5000001.00	10000000.00	50000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
6	3	1	10000001.00	15000000.00	85000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
7	3	1	15000001.00	20000000.00	100000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
8	3	1	20000001.00	25000000.00	125000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
9	3	1	25000001.00	50000000.00	150000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
10	3	1	50000001.00	75000000.00	200000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
11	3	1	75000001.00	100000000.00	225000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
12	3	1	100000001.00	\N	250000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
13	5	1	0.00	500000.00	0.00	2026-11-19 11:02:59	2026-11-19 11:02:59
14	5	1	500001.00	1000000.00	10000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
15	5	1	1000001.00	2500000.00	25000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
16	5	1	2500001.00	5000000.00	40000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
17	5	1	5000001.00	10000000.00	50000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
18	5	1	10000001.00	15000000.00	85000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
19	5	1	15000001.00	20000000.00	100000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
20	5	1	20000001.00	25000000.00	125000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
21	5	1	25000001.00	50000000.00	150000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
22	5	1	50000001.00	75000000.00	200000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
23	5	1	75000001.00	100000000.00	225000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
24	5	1	100000001.00	\N	250000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
25	2	1	0.00	500000.00	0.00	2026-11-19 11:02:59	2026-11-19 11:02:59
26	2	1	500001.00	1000000.00	10000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
27	2	1	1000001.00	2500000.00	25000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
28	2	1	2500001.00	5000000.00	40000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
29	2	1	5000001.00	10000000.00	50000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
30	2	1	10000001.00	15000000.00	85000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
31	2	1	15000001.00	20000000.00	100000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
32	2	1	20000001.00	25000000.00	125000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
33	2	1	25000001.00	50000000.00	150000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
34	2	1	50000001.00	75000000.00	200000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
35	2	1	75000001.00	100000000.00	225000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
36	2	1	100000001.00	\N	250000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
37	1	1	0.00	500000.00	0.00	2026-11-19 11:02:59	2026-11-19 11:02:59
38	1	1	500001.00	1000000.00	10000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
39	1	1	1000001.00	2500000.00	25000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
40	1	1	2500001.00	5000000.00	40000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
41	1	1	5000001.00	10000000.00	50000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
42	1	1	10000001.00	15000000.00	85000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
43	1	1	15000001.00	20000000.00	100000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
44	1	1	20000001.00	25000000.00	125000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
45	1	1	25000001.00	50000000.00	150000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
46	1	1	50000001.00	75000000.00	200000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
47	1	1	75000001.00	100000000.00	225000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
48	1	1	100000001.00	\N	250000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
49	4	1	0.00	500000.00	0.00	2026-11-19 11:02:59	2026-11-19 11:02:59
50	4	1	500001.00	1000000.00	10000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
51	4	1	1000001.00	2500000.00	25000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
52	4	1	2500001.00	5000000.00	40000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
53	4	1	5000001.00	10000000.00	50000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
54	4	1	10000001.00	15000000.00	85000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
55	4	1	15000001.00	20000000.00	100000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
56	4	1	20000001.00	25000000.00	125000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
57	4	1	25000001.00	50000000.00	150000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
58	4	1	50000001.00	75000000.00	200000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
59	4	1	75000001.00	100000000.00	225000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
60	4	1	100000001.00	\N	250000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
61	6	1	0.00	500000.00	0.00	2026-11-19 11:02:59	2026-11-19 11:02:59
62	6	1	500001.00	1000000.00	10000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
63	6	1	1000001.00	2500000.00	25000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
64	6	1	2500001.00	5000000.00	40000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
65	6	1	5000001.00	10000000.00	50000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
66	6	1	10000001.00	15000000.00	85000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
67	6	1	15000001.00	20000000.00	100000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
68	6	1	20000001.00	25000000.00	125000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
69	6	1	25000001.00	50000000.00	150000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
70	6	1	50000001.00	75000000.00	200000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
71	6	1	75000001.00	100000000.00	225000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
72	6	1	100000001.00	\N	250000.00	2026-11-19 11:02:59	2026-11-19 11:02:59
73	3	3	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
74	3	3	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
75	3	3	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
76	3	3	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
77	3	3	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
78	3	3	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
79	3	3	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
80	3	3	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
81	3	3	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
82	3	3	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
83	3	3	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
84	3	3	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
85	5	3	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
86	5	3	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
87	5	3	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
88	5	3	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
89	5	3	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
90	5	3	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
91	5	3	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
92	5	3	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
93	5	3	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
94	5	3	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
95	5	3	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
96	5	3	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
97	2	3	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
98	2	3	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
99	2	3	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
100	2	3	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
101	2	3	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
102	2	3	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
103	2	3	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
104	2	3	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
105	2	3	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
106	2	3	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
107	2	3	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
108	2	3	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
109	1	3	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
110	1	3	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
111	1	3	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
112	1	3	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
113	1	3	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
114	1	3	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
115	1	3	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
116	1	3	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
117	1	3	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
118	1	3	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
119	1	3	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
120	1	3	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
121	4	3	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
122	4	3	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
123	4	3	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
124	4	3	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
125	4	3	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
126	4	3	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
127	4	3	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
128	4	3	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
129	4	3	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
130	4	3	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
131	4	3	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
132	4	3	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
133	6	3	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
134	6	3	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
135	6	3	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
136	6	3	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
137	6	3	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
138	6	3	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
139	6	3	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
140	6	3	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
141	6	3	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
142	6	3	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
143	6	3	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
144	6	3	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
145	3	5	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
146	3	5	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
147	3	5	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
148	3	5	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
149	3	5	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
150	3	5	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
151	3	5	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
152	3	5	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
153	3	5	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
154	3	5	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
155	3	5	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
156	3	5	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
157	5	5	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
158	5	5	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
159	5	5	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
160	5	5	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
161	5	5	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
162	5	5	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
163	5	5	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
164	5	5	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
165	5	5	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
166	5	5	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
167	5	5	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
168	5	5	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
169	2	5	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
170	2	5	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
171	2	5	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
172	2	5	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
173	2	5	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
174	2	5	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
175	2	5	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
176	2	5	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
177	2	5	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
178	2	5	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
179	2	5	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
180	2	5	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
181	1	5	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
182	1	5	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
183	1	5	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
184	1	5	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
185	1	5	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
186	1	5	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
187	1	5	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
188	1	5	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
189	1	5	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
190	1	5	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
191	1	5	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
192	1	5	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
193	4	5	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
194	4	5	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
195	4	5	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
196	4	5	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
197	4	5	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
198	4	5	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
199	4	5	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
200	4	5	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
201	4	5	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
202	4	5	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
203	4	5	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
204	4	5	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
205	6	5	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
206	6	5	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
207	6	5	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
208	6	5	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
209	6	5	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
210	6	5	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
211	6	5	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
212	6	5	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
213	6	5	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
214	6	5	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
215	6	5	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
216	6	5	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
217	3	7	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
218	3	7	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
219	3	7	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
220	3	7	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
221	3	7	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
222	3	7	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
223	3	7	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
224	3	7	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
225	3	7	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
226	3	7	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
227	3	7	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
228	3	7	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
229	5	7	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
230	5	7	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
231	5	7	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
232	5	7	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
233	5	7	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
234	5	7	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
235	5	7	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
236	5	7	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
237	5	7	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
238	5	7	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
239	5	7	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
240	5	7	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
241	2	7	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
242	2	7	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
243	2	7	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
244	2	7	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
245	2	7	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
246	2	7	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
247	2	7	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
248	2	7	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
249	2	7	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
250	2	7	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
251	2	7	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
252	2	7	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
253	1	7	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
254	1	7	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
255	1	7	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
256	1	7	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
257	1	7	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
258	1	7	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
259	1	7	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
260	1	7	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
261	1	7	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
262	1	7	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
263	1	7	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
264	1	7	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
265	4	7	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
266	4	7	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
267	4	7	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
268	4	7	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
269	4	7	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
270	4	7	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
271	4	7	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
272	4	7	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
273	4	7	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
274	4	7	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
275	4	7	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
276	4	7	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
277	6	7	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
278	6	7	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
279	6	7	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
280	6	7	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
281	6	7	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
282	6	7	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
283	6	7	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
284	6	7	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
285	6	7	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
286	6	7	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
287	6	7	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
288	6	7	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
289	3	6	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
290	3	6	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
291	3	6	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
292	3	6	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
293	3	6	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
294	3	6	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
295	3	6	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
296	3	6	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
297	3	6	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
298	3	6	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
299	3	6	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
300	3	6	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
301	5	6	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
302	5	6	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
303	5	6	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
304	5	6	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
305	5	6	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
306	5	6	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
307	5	6	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
308	5	6	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
309	5	6	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
310	5	6	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
311	5	6	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
312	5	6	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
313	2	6	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
314	2	6	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
315	2	6	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
316	2	6	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
317	2	6	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
318	2	6	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
319	2	6	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
320	2	6	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
321	2	6	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
322	2	6	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
323	2	6	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
324	2	6	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
325	1	6	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
326	1	6	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
327	1	6	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
328	1	6	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
329	1	6	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
330	1	6	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
331	1	6	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
332	1	6	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
333	1	6	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
334	1	6	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
335	1	6	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
336	1	6	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
337	4	6	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
338	4	6	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
339	4	6	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
340	4	6	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
341	4	6	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
342	4	6	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
343	4	6	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
344	4	6	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
345	4	6	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
346	4	6	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
347	4	6	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
348	4	6	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
349	6	6	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
350	6	6	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
351	6	6	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
352	6	6	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
353	6	6	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
354	6	6	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
355	6	6	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
356	6	6	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
357	6	6	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
358	6	6	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
359	6	6	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
360	6	6	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
361	3	8	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
362	3	8	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
363	3	8	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
364	3	8	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
365	3	8	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
366	3	8	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
367	3	8	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
368	3	8	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
369	3	8	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
370	3	8	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
371	3	8	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
372	3	8	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
373	5	8	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
374	5	8	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
375	5	8	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
376	5	8	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
377	5	8	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
378	5	8	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
379	5	8	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
380	5	8	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
381	5	8	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
382	5	8	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
383	5	8	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
384	5	8	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
385	2	8	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
386	2	8	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
387	2	8	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
388	2	8	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
389	2	8	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
390	2	8	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
391	2	8	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
392	2	8	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
393	2	8	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
394	2	8	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
395	2	8	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
396	2	8	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
397	1	8	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
398	1	8	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
399	1	8	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
400	1	8	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
401	1	8	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
402	1	8	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
403	1	8	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
404	1	8	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
405	1	8	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
406	1	8	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
407	1	8	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
408	1	8	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
409	4	8	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
410	4	8	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
411	4	8	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
412	4	8	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
413	4	8	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
414	4	8	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
415	4	8	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
416	4	8	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
417	4	8	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
418	4	8	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
419	4	8	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
420	4	8	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
421	6	8	0.00	500000.00	0.00	2026-11-19 11:25:23	2026-11-19 11:25:23
422	6	8	500001.00	1000000.00	10000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
423	6	8	1000001.00	2500000.00	25000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
424	6	8	2500001.00	5000000.00	40000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
425	6	8	5000001.00	10000000.00	50000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
426	6	8	10000001.00	15000000.00	85000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
427	6	8	15000001.00	20000000.00	100000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
428	6	8	20000001.00	25000000.00	125000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
429	6	8	25000001.00	50000000.00	150000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
430	6	8	50000001.00	75000000.00	200000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
431	6	8	75000001.00	100000000.00	225000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
432	6	8	100000001.00	\N	250000.00	2026-11-19 11:25:23	2026-11-19 11:25:23
433	2	2	1.00	1000000000.00	25000.00	2026-11-25 09:41:03	2026-11-25 09:41:03
\.


--
-- Data for Name: approval_positions; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.approval_positions (id, code, name, rank, roles, is_active, created_at, updated_at) FROM stdin;
1	kepala_cabang	Kepala Cabang	0	[]	t	2026-11-12 10:22:17	2026-11-12 10:22:17
2	area_manager	Area Manager	1	["area_manager"]	t	2026-11-12 10:22:17	2026-11-12 10:22:17
3	gm	GM Sales & Distribution	2	["gm_sd"]	t	2026-11-12 10:22:17	2026-11-12 10:22:17
6	direktur_utama_keuangan	Direktur Utama & Direktur Keuangan	4	["direktur_utama","direktur_keuangan"]	t	2026-11-12 10:22:17	2026-11-12 10:22:17
4	gm_direktur_utama	GM S&D & Direktur Utama	3	["gm_sd","direktur_utama"]	t	2026-11-12 10:22:17	2026-11-12 10:59:06
5	direktur_utama	Direktur Utama	4	["direktur_utama"]	t	2026-11-12 10:22:17	2026-11-12 10:59:16
\.


--
-- Data for Name: approval_steps; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.approval_steps (id, submission_id, sequence, role, sheet, is_wet_signature, status, decided_by, decided_at, note, created_at, updated_at, assigned_user_id, assigned_title) FROM stdin;
1	1	1	area_manager	1	f	disetujui	22	2026-11-12 13:30:03	setuju	2026-11-12 13:25:59	2026-11-12 13:30:03	\N	\N
2	1	2	direktur_pt	1	f	disetujui	18	2026-11-12 13:31:54	\N	2026-11-12 13:25:59	2026-11-12 13:31:54	\N	\N
3	1	3	gm_sd	2	f	disetujui	19	2026-11-12 13:35:09	\N	2026-11-12 13:25:59	2026-11-12 13:35:09	\N	\N
4	1	4	direktur_utama	2	f	disetujui	20	2026-11-12 13:38:22	\N	2026-11-12 13:25:59	2026-11-12 13:38:22	\N	\N
5	2	1	area_manager	1	f	disetujui	22	2026-11-12 16:15:19	\N	2026-11-12 16:00:45	2026-11-12 16:15:19	\N	\N
6	2	2	direktur_pt	1	f	disetujui	18	2026-11-12 16:23:36	\N	2026-11-12 16:00:45	2026-11-12 16:23:36	\N	\N
7	2	3	gm_sd	2	f	disetujui	19	2026-11-12 16:24:53	\N	2026-11-12 16:00:45	2026-11-12 16:24:53	\N	\N
8	2	4	direktur_utama	2	f	disetujui	20	2026-11-12 16:25:39	\N	2026-11-12 16:00:45	2026-11-12 16:25:39	\N	\N
9	3	1	area_manager	1	f	disetujui	22	2026-12-04 10:27:41	\N	2026-12-04 10:21:09	2026-12-04 10:27:41	\N	\N
\.


--
-- Data for Name: archive_downloads; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.archive_downloads (id, submission_id, user_id, counts_for_retention, downloaded_at) FROM stdin;
1	1	23	t	2026-11-12 13:39:47
2	1	1	f	2026-11-12 13:58:10
3	2	23	t	2026-11-17 13:09:05
4	2	1	f	2026-11-17 13:56:46
5	2	1	f	2026-12-03 16:49:56
6	2	1	f	2026-12-03 16:50:01
7	2	1	f	2026-12-03 16:52:41
8	2	23	t	2026-12-04 09:24:11
9	3	23	t	2026-12-04 10:30:45
\.


--
-- Data for Name: areas; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.areas (id, company_id, name, created_at, updated_at, code) FROM stdin;
4	2	Area Jasela	2026-11-11 16:45:40	2026-11-11 16:45:40	016
5	2	Area Bodetabek	2026-11-11 16:45:40	2026-11-11 16:45:40	017
6	2	Area Jatura	2026-11-11 16:45:40	2026-11-11 16:45:40	002
7	6	Area GTAM Sumenep	2026-11-11 16:45:40	2026-11-11 16:45:40	003
8	6	Area GTAM Pantura Timur	2026-11-11 16:45:40	2026-11-11 16:45:40	004
9	6	Area GTAM Pamekasan	2026-11-11 16:45:40	2026-11-11 16:45:40	005
10	6	Area GTAM Sampang	2026-11-11 16:45:40	2026-11-11 16:45:40	006
11	6	Area GTAM Bangkalan Timur	2026-11-11 16:45:40	2026-11-11 16:45:40	018
12	6	Area GTAM Bangkalan Barat	2026-11-11 16:45:40	2026-11-11 16:45:40	007
13	6	Area GTAM Surabaya Raya	2026-11-11 16:45:40	2026-11-11 16:45:40	008
14	5	Area Lombok Barat	2026-11-11 16:45:40	2026-11-11 16:45:40	009
15	5	Area Lombok Timur	2026-11-11 16:45:40	2026-11-11 16:45:40	010
16	5	Area Bima	2026-11-11 16:45:40	2026-11-11 16:45:40	011
17	5	Area Sumbawa	2026-11-11 16:45:40	2026-11-11 16:45:40	015
18	3	Area GCAM Kupang	2026-11-11 16:45:40	2026-11-11 16:45:40	013
19	3	Area GCAM Maumere	2026-11-11 16:45:40	2026-11-11 16:45:40	022
20	4	Area Jakarta	2026-11-11 16:45:40	2026-11-11 16:45:40	014
21	1	Area GHTS Makassar	2026-11-11 16:45:40	2026-11-11 16:45:40	012
22	1	Area GHTS Pare Pare	2026-11-11 16:45:40	2026-11-11 16:45:40	021
23	1	Area GHTS Jeneponto	2026-11-11 16:45:40	2026-11-11 16:45:40	020
24	1	Area GHTS Pangkep	2026-11-11 16:45:40	2026-11-11 16:45:40	019
3	2	Area Bandung Raya	2026-11-11 16:45:40	2026-11-12 11:18:10	001
\.


--
-- Data for Name: audit_logs; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.audit_logs (id, user_id, subject_type, subject_id, action, old_values, new_values, created_at, username, description, method, url, ip_address, admin_only) FROM stdin;
234	1	\N	\N	read	\N	\N	2026-12-04 14:02:15	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
304	1	\N	\N	read	\N	\N	2026-12-08 10:47:10	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
328	23	\N	\N	read	\N	\N	2026-12-08 13:22:46	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
352	25	\N	\N	read	\N	\N	2026-12-08 14:12:49	litan	Membuka menu Profil	GET	/profil	127.0.0.1	f
374	1	\N	\N	read	\N	\N	2026-12-10 08:40:09	natasha_f	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
235	1	\N	\N	read	\N	\N	2026-12-04 14:02:17	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
305	1	\N	\N	read	\N	\N	2026-12-08 10:47:33	natasha_f	Mengunduh Excel Log Audit	GET	/master/log-audit/excel	127.0.0.1	f
329	23	\N	\N	read	\N	\N	2026-12-08 13:24:02	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
353	25	\N	\N	read	\N	\N	2026-12-08 14:12:56	litan	Membuka Dashboard	GET	/	127.0.0.1	f
375	1	\N	\N	logout	\N	\N	2026-12-10 08:40:17	natasha_f	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
236	1	\N	\N	read	\N	\N	2026-12-04 14:08:02	natasha_f	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
278	1	\N	\N	login	\N	\N	2026-12-07 09:52:02	natasha_f	Masuk ke aplikasi	POST	/login	127.0.0.1	f
306	1	\N	\N	read	\N	\N	2026-12-08 10:47:50	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
330	23	\N	\N	read	\N	\N	2026-12-08 13:24:05	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
354	25	\N	\N	read	\N	\N	2026-12-08 14:12:59	litan	Membuka menu Profil	GET	/profil	127.0.0.1	f
376	23	\N	\N	login	\N	\N	2026-12-10 08:40:29	delis_m	Masuk ke aplikasi	POST	/login	127.0.0.1	f
237	1	\N	\N	read	\N	\N	2026-12-04 14:08:04	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
279	1	\N	\N	read	\N	\N	2026-12-07 09:52:03	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
307	1	\N	\N	read	\N	\N	2026-12-08 10:48:01	natasha_f	Mengunduh Excel Log Audit	GET	/master/log-audit/excel	127.0.0.1	f
331	23	User	23	update	{"password":"*****","password_changed_at":null}	{"password":"*****","password_changed_at":"2026-12-08 13:24:47"}	2026-12-08 13:24:47	delis_m	Mengganti kata sandi	PUT	/profil/password	127.0.0.1	t
355	25	User	25	update	{"signature_path":null}	{"signature_path":"user-signatures\\/619b5119-0df8-453d-9168-f25213f81b2b.png"}	2026-12-08 14:13:12	litan	Mengunggah tanda tangan tersimpan	POST	/profil/tanda-tangan	127.0.0.1	f
377	23	\N	\N	read	\N	\N	2026-12-10 08:40:29	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
238	1	\N	\N	read	\N	\N	2026-12-04 14:08:10	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
280	1	\N	\N	read	\N	\N	2026-12-07 09:52:11	natasha_f	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
308	1	\N	\N	read	\N	\N	2026-12-08 10:48:45	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
332	23	\N	\N	read	\N	\N	2026-12-08 13:24:48	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
356	25	\N	\N	read	\N	\N	2026-12-08 14:13:13	litan	Membuka menu Profil	GET	/profil	127.0.0.1	f
378	23	\N	\N	read	\N	\N	2026-12-10 08:40:48	delis_m	Membuka notifikasi	GET	/notifikasi/fc364b1b-d7a1-4b83-8b11-b954e6ce6156	127.0.0.1	f
239	1	\N	\N	read	\N	\N	2026-12-04 14:20:50	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
281	1	\N	\N	logout	\N	\N	2026-12-07 09:52:16	natasha_f	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
309	1	\N	\N	read	\N	\N	2026-12-08 10:48:48	natasha_f	Melihat detail Pengajuan: DEV/2612/A01002/001	GET	/pengajuan/3	127.0.0.1	f
333	23	\N	\N	logout	\N	\N	2026-12-08 13:24:54	delis_m	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
357	25	\N	\N	read	\N	\N	2026-12-08 14:48:00	litan	Membuka notifikasi	GET	/notifikasi/98ab8724-02ad-4d94-a935-f48080a85aa9	127.0.0.1	f
379	23	\N	\N	read	\N	\N	2026-12-10 08:40:48	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
240	1	\N	\N	read	\N	\N	2026-12-04 14:20:58	natasha_f	Melihat detail Pengajuan: DEV/2612/A01002/001	GET	/pengajuan/3	127.0.0.1	f
282	23	\N	\N	login	\N	\N	2026-12-07 09:52:22	delis_m	Masuk ke aplikasi	POST	/login	127.0.0.1	f
310	1	\N	\N	read	\N	\N	2026-12-08 10:48:53	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
334	1	\N	\N	login	\N	\N	2026-12-08 13:25:27	natasha_f	Masuk ke aplikasi	POST	/login	127.0.0.1	f
358	25	\N	\N	read	\N	\N	2026-12-08 14:48:00	litan	Membuka menu Profil	GET	/profil	127.0.0.1	f
380	23	\N	\N	logout	\N	\N	2026-12-10 08:40:54	delis_m	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
241	1	\N	\N	read	\N	\N	2026-12-04 14:21:06	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
283	23	\N	\N	read	\N	\N	2026-12-07 09:52:23	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
311	1	\N	\N	read	\N	\N	2026-12-08 10:49:00	natasha_f	Membuka menu Arsip	GET	/arsip	127.0.0.1	f
335	1	\N	\N	read	\N	\N	2026-12-08 13:25:28	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
359	25	\N	\N	read	\N	\N	2026-12-08 14:48:05	litan	Membuka Dashboard	GET	/	127.0.0.1	f
381	1	\N	\N	login	\N	\N	2026-12-10 08:47:29	natasha_f	Masuk ke aplikasi	POST	/login	127.0.0.1	f
242	1	\N	\N	login	\N	\N	2026-12-04 16:28:26	natasha_f	Masuk ke aplikasi	POST	/login	127.0.0.1	f
284	23	\N	\N	read	\N	\N	2026-12-07 09:52:29	delis_m	Membuka notifikasi	GET	/notifikasi/940c4e77-52dd-4276-a52d-57c057896c7d	127.0.0.1	f
312	1	\N	\N	read	\N	\N	2026-12-08 10:55:19	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
336	1	\N	\N	read	\N	\N	2026-12-08 13:25:31	natasha_f	Membuka menu Master Pengguna	GET	/master/pengguna	127.0.0.1	f
360	25	\N	\N	read	\N	\N	2026-12-08 14:48:20	litan	Melihat detail Pengajuan: DEV/2612/A01002/001	GET	/pengajuan/3	127.0.0.1	f
382	1	\N	\N	read	\N	\N	2026-12-10 08:47:29	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
243	1	\N	\N	read	\N	\N	2026-12-04 16:28:27	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
285	23	\N	\N	read	\N	\N	2026-12-07 09:52:29	delis_m	Melihat detail Pengajuan: DEV/2612/A01002/001	GET	/pengajuan/3	127.0.0.1	f
313	1	\N	\N	read	\N	\N	2026-12-08 10:55:34	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
337	1	\N	\N	read	\N	\N	2026-12-08 13:25:41	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
361	25	\N	\N	read	\N	\N	2026-12-08 14:48:23	litan	Membuka Dashboard	GET	/	127.0.0.1	f
383	1	\N	\N	read	\N	\N	2026-12-10 08:47:57	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
244	1	\N	\N	read	\N	\N	2026-12-04 16:28:29	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
286	23	\N	\N	read	\N	\N	2026-12-07 09:52:33	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
314	1	\N	\N	read	\N	\N	2026-12-08 11:32:33	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
338	1	\N	\N	read	\N	\N	2026-12-08 13:27:22	natasha_f	Membuka menu Master Pengguna	GET	/master/pengguna	127.0.0.1	f
362	25	\N	\N	read	\N	\N	2026-12-08 14:48:26	litan	Membuka menu Arsip	GET	/arsip	127.0.0.1	f
384	1	User	1	update	{"password":"*****","password_changed_at":null}	{"password":"*****","password_changed_at":"2026-12-10 08:48:13"}	2026-12-10 08:48:13	natasha_f	Mengganti kata sandi	PUT	/profil/password	127.0.0.1	t
245	1	\N	\N	read	\N	\N	2026-12-04 17:08:15	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
287	23	\N	\N	read	\N	\N	2026-12-07 09:52:35	delis_m	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
315	1	User	1	update	{"signature_path":null}	{"signature_path":"user-signatures\\/bdc66884-f0ba-41c0-8046-224f527e4b5f.png"}	2026-12-08 11:32:39	natasha_f	Mengunggah tanda tangan tersimpan	POST	/profil/tanda-tangan	127.0.0.1	f
339	1	\N	\N	read	\N	\N	2026-12-08 13:27:27	natasha_f	Membuka formulir ubah Master Pengguna: delis_m	GET	/master/pengguna/23/ubah	127.0.0.1	f
363	25	\N	\N	logout	\N	\N	2026-12-08 14:48:40	litan	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
385	1	\N	\N	read	\N	\N	2026-12-10 08:48:17	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
246	1	\N	\N	read	\N	\N	2026-12-04 17:08:17	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
288	23	\N	\N	read	\N	\N	2026-12-07 09:52:37	delis_m	Membuka formulir pengajuan baru	GET	/pengajuan/create	127.0.0.1	f
316	1	\N	\N	read	\N	\N	2026-12-08 11:32:40	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
340	1	\N	\N	read	\N	\N	2026-12-08 13:27:47	natasha_f	Membuka formulir ubah Master Pengguna: litan	GET	/master/pengguna/25/ubah	127.0.0.1	f
364	1	\N	\N	login	\N	\N	2026-12-08 15:27:26	natasha_f	Masuk ke aplikasi	POST	/login	127.0.0.1	f
247	1	\N	\N	read	\N	\N	2026-12-04 17:08:20	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
289	23	\N	\N	read	\N	\N	2026-12-07 10:45:29	delis_m	Membuka menu Persetujuan	GET	/persetujuan	127.0.0.1	f
317	1	\N	\N	logout	\N	\N	2026-12-08 11:32:47	natasha_f	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
341	1	\N	\N	read	\N	\N	2026-12-08 13:28:11	natasha_f	Membuka formulir ubah Master Pengguna: suyat	GET	/master/pengguna/18/ubah	127.0.0.1	f
365	1	\N	\N	read	\N	\N	2026-12-08 15:27:26	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
224	1	Product	4	update	{"code":"ELK"}	{"code":"GEL"}	2026-11-12 15:27:53	natasha_f	Perubahan master Product	\N	\N	\N	f
248	1	\N	\N	read	\N	\N	2026-12-04 17:08:23	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
290	23	\N	\N	read	\N	\N	2026-12-07 10:45:30	delis_m	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
318	23	\N	\N	login	\N	\N	2026-12-08 11:32:55	delis_m	Masuk ke aplikasi	POST	/login	127.0.0.1	f
342	1	\N	\N	read	\N	\N	2026-12-08 14:10:54	natasha_f	Membuka menu Master Pengguna	GET	/master/pengguna	127.0.0.1	f
366	1	\N	\N	read	\N	\N	2026-12-08 16:43:01	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
249	1	\N	\N	read	\N	\N	2026-12-04 17:08:27	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
291	23	\N	\N	read	\N	\N	2026-12-07 10:45:31	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
319	23	\N	\N	read	\N	\N	2026-12-08 11:32:56	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
343	1	\N	\N	read	\N	\N	2026-12-08 14:11:09	natasha_f	Membuka formulir ubah Master Pengguna: litan	GET	/master/pengguna/25/ubah	127.0.0.1	f
367	1	\N	\N	read	\N	\N	2026-12-08 16:43:06	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
250	1	\N	\N	logout	\N	\N	2026-12-04 17:08:39	natasha_f	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
292	23	\N	\N	read	\N	\N	2026-12-07 10:45:33	delis_m	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
320	23	\N	\N	read	\N	\N	2026-12-08 11:33:00	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
344	1	\N	\N	read	\N	\N	2026-12-08 14:11:24	natasha_f	Membuka menu Master Pengguna	GET	/master/pengguna	127.0.0.1	f
368	1	\N	\N	read	\N	\N	2026-12-08 16:45:15	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
293	23	\N	\N	read	\N	\N	2026-12-07 10:45:36	delis_m	Membuka formulir pengajuan baru	GET	/pengajuan/create	127.0.0.1	f
321	23	\N	\N	read	\N	\N	2026-12-08 11:51:18	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
345	1	\N	\N	read	\N	\N	2026-12-08 14:11:30	natasha_f	Membuka formulir ubah Master Pengguna: litan	GET	/master/pengguna/25/ubah	127.0.0.1	f
369	1	\N	\N	logout	\N	\N	2026-12-08 16:46:31	natasha_f	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
294	23	\N	\N	read	\N	\N	2026-12-07 10:47:31	delis_m	Membuka formulir pengajuan baru	GET	/pengajuan/create	127.0.0.1	f
322	23	\N	\N	read	\N	\N	2026-12-08 12:23:12	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
346	1	User	25	update	{"password":"*****"}	{"password":"*****"}	2026-12-08 14:11:36	natasha_f	Mengubah data Master Pengguna: litan	PUT	/master/pengguna/25	127.0.0.1	t
370	1	\N	\N	login	\N	\N	2026-12-10 08:37:43	natasha_f	Masuk ke aplikasi	POST	/login	127.0.0.1	f
295	23	\N	\N	read	\N	\N	2026-12-07 11:41:44	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
323	\N	User	18	update	{"position":"Direktur PT. Gadai Cahaya Dana Abadi","signing_order":null}	{"position":"Direktur Utama","signing_order":1}	2026-12-08 13:19:01	\N	Sistem: Mengubah data Pengguna	\N	\N	\N	f
324	\N	User	25	create	\N	{"name":"Litan","username":"litan","must_change_password":true,"role":"direktur_pt","position":"Direktur","company_id":2,"signing_order":2,"is_alternate":false,"is_active":true,"id":25}	2026-12-08 13:19:01	\N	Sistem: Menambah data Pengguna	\N	\N	\N	f
347	1	\N	\N	read	\N	\N	2026-12-08 14:11:40	natasha_f	Membuka menu Master Pengguna	GET	/master/pengguna	127.0.0.1	f
371	1	\N	\N	read	\N	\N	2026-12-10 08:37:46	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
296	23	\N	\N	read	\N	\N	2026-12-07 11:41:46	delis_m	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
325	23	\N	\N	read	\N	\N	2026-12-08 13:22:33	delis_m	Membuka Dashboard	GET	/	127.0.0.1	f
348	1	\N	\N	logout	\N	\N	2026-12-08 14:11:45	natasha_f	Keluar dari aplikasi	POST	/logout	127.0.0.1	f
372	1	\N	\N	read	\N	\N	2026-12-10 08:38:21	natasha_f	Membuka menu Profil	GET	/profil	127.0.0.1	f
230	\N	Product	1	update	{"name":"Gadai Reguler"}	{"name":"Gadai Emas Reguler"}	2026-11-19 11:29:14	\N	Perubahan master Product	\N	\N	\N	f
231	\N	Product	5	update	{"name":"Rahn Reguler"}	{"name":"Rahn Emas Reguler"}	2026-11-19 11:29:14	\N	Perubahan master Product	\N	\N	\N	f
232	\N	Product	6	update	{"name":"Rahn Emas Berkah"}	{"name":"Rahn Spesial Berkah"}	2026-11-19 11:29:14	\N	Perubahan master Product	\N	\N	\N	f
3	1	ApprovalPosition	7	create	\N	{"name":"Direktur PT","rank":3,"roles":"[\\"gm_sd\\"]","is_active":true,"code":"direktur_pt","updated_at":"2026-11-12 10:49:29","created_at":"2026-11-12 10:49:29","id":7}	2026-11-12 10:49:29	natasha_f	Perubahan master ApprovalPosition	\N	\N	\N	f
8	1	MenuPermission	39	create	\N	{"menu":"pengajuan","role":"teller","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":39}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
9	1	MenuPermission	40	create	\N	{"menu":"persetujuan","role":"teller","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":40}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
10	1	MenuPermission	41	create	\N	{"menu":"arsip","role":"teller","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":41}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
11	1	MenuPermission	42	create	\N	{"menu":"pengajuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":42}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
12	1	MenuPermission	43	create	\N	{"menu":"persetujuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":43}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
13	1	MenuPermission	44	create	\N	{"menu":"arsip","role":"penaksir","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":44}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
14	1	MenuPermission	45	create	\N	{"menu":"pengajuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":45}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
15	1	MenuPermission	46	create	\N	{"menu":"persetujuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":46}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
16	1	MenuPermission	47	create	\N	{"menu":"arsip","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":47}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
17	1	MenuPermission	48	create	\N	{"menu":"pengajuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":48}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
18	1	MenuPermission	49	create	\N	{"menu":"persetujuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":49}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
19	1	MenuPermission	50	create	\N	{"menu":"arsip","role":"area_manager","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":50}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
20	1	MenuPermission	51	create	\N	{"menu":"pengajuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":51}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
21	1	MenuPermission	52	create	\N	{"menu":"persetujuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":52}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
22	1	MenuPermission	53	create	\N	{"menu":"arsip","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":53}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
23	1	MenuPermission	54	create	\N	{"menu":"pengajuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":54}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
24	1	MenuPermission	55	create	\N	{"menu":"persetujuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":55}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
25	1	MenuPermission	56	create	\N	{"menu":"arsip","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":56}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
26	1	MenuPermission	57	create	\N	{"menu":"pengajuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":57}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
27	1	MenuPermission	58	create	\N	{"menu":"persetujuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":58}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
28	1	MenuPermission	59	create	\N	{"menu":"arsip","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":59}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
29	1	MenuPermission	60	create	\N	{"menu":"pengajuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":60}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
30	1	MenuPermission	61	create	\N	{"menu":"persetujuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":61}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
31	1	MenuPermission	62	create	\N	{"menu":"arsip","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":62}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
32	1	MenuPermission	63	create	\N	{"menu":"pengajuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":63}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
33	1	MenuPermission	64	create	\N	{"menu":"persetujuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":64}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
34	1	MenuPermission	65	create	\N	{"menu":"arsip","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":65}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
35	1	MenuPermission	66	create	\N	{"menu":"pengajuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":66}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
36	1	MenuPermission	67	create	\N	{"menu":"persetujuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":67}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
37	1	MenuPermission	68	create	\N	{"menu":"arsip","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":68}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
38	1	MenuPermission	69	create	\N	{"menu":"pengajuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":69}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
39	1	MenuPermission	70	create	\N	{"menu":"arsip","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":70}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
40	1	MenuPermission	71	create	\N	{"menu":"pengajuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":71}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
41	1	MenuPermission	72	create	\N	{"menu":"arsip","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":72}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
42	1	MenuPermission	73	create	\N	{"menu":"perusahaan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":73}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
43	1	MenuPermission	74	create	\N	{"menu":"area","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":74}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
44	1	MenuPermission	75	create	\N	{"menu":"cabang","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":75}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
297	23	\N	\N	read	\N	\N	2026-12-07 11:41:47	delis_m	Membuka menu Pengajuan	GET	/pengajuan	127.0.0.1	f
45	1	MenuPermission	76	create	\N	{"menu":"pengguna","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":76}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
46	1	MenuPermission	77	create	\N	{"menu":"produk","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":77}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
47	1	MenuPermission	78	create	\N	{"menu":"kategori_jaminan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":78}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
48	1	MenuPermission	79	create	\N	{"menu":"pinjaman","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":79}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
49	1	MenuPermission	80	create	\N	{"menu":"sewa","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":80}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
50	1	MenuPermission	81	create	\N	{"menu":"ltv","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":81}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
51	1	MenuPermission	82	create	\N	{"menu":"stle","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":82}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
52	1	MenuPermission	83	create	\N	{"menu":"delegasi","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":83}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
53	1	MenuPermission	84	create	\N	{"menu":"log_audit","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:07:57","created_at":"2026-11-12 13:07:57","id":84}	2026-11-12 13:07:57	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
54	1	MenuPermission	85	create	\N	{"menu":"pengajuan","role":"teller","access":"view","updated_at":"2026-11-12 13:08:46","created_at":"2026-11-12 13:08:46","id":85}	2026-11-12 13:08:46	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
55	1	MenuPermission	86	create	\N	{"menu":"persetujuan","role":"teller","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":86}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
56	1	MenuPermission	87	create	\N	{"menu":"arsip","role":"teller","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":87}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
57	1	MenuPermission	88	create	\N	{"menu":"pengajuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":88}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
58	1	MenuPermission	89	create	\N	{"menu":"persetujuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":89}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
59	1	MenuPermission	90	create	\N	{"menu":"arsip","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":90}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
60	1	MenuPermission	91	create	\N	{"menu":"pengajuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":91}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
61	1	MenuPermission	92	create	\N	{"menu":"persetujuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":92}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
62	1	MenuPermission	93	create	\N	{"menu":"arsip","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":93}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
63	1	MenuPermission	94	create	\N	{"menu":"pengajuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":94}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
64	1	MenuPermission	95	create	\N	{"menu":"persetujuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":95}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
65	1	MenuPermission	96	create	\N	{"menu":"arsip","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":96}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
66	1	MenuPermission	97	create	\N	{"menu":"pengajuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":97}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
67	1	MenuPermission	98	create	\N	{"menu":"persetujuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":98}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
68	1	MenuPermission	99	create	\N	{"menu":"arsip","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":99}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
69	1	MenuPermission	100	create	\N	{"menu":"pengajuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":100}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
70	1	MenuPermission	101	create	\N	{"menu":"persetujuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":101}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
71	1	MenuPermission	102	create	\N	{"menu":"arsip","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":102}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
72	1	MenuPermission	103	create	\N	{"menu":"pengajuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":103}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
298	23	\N	\N	read	\N	\N	2026-12-07 11:41:49	delis_m	Membuka formulir pengajuan baru	GET	/pengajuan/create	127.0.0.1	f
326	23	\N	\N	read	\N	\N	2026-12-08 13:22:39	delis_m	Membuka menu Profil	GET	/profil	127.0.0.1	f
73	1	MenuPermission	104	create	\N	{"menu":"persetujuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":104}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
74	1	MenuPermission	105	create	\N	{"menu":"arsip","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":105}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
75	1	MenuPermission	106	create	\N	{"menu":"pengajuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":106}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
76	1	MenuPermission	107	create	\N	{"menu":"persetujuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":107}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
77	1	MenuPermission	108	create	\N	{"menu":"arsip","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":108}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
78	1	MenuPermission	109	create	\N	{"menu":"pengajuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":109}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
79	1	MenuPermission	110	create	\N	{"menu":"persetujuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":110}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
80	1	MenuPermission	111	create	\N	{"menu":"arsip","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":111}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
81	1	MenuPermission	112	create	\N	{"menu":"pengajuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":112}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
82	1	MenuPermission	113	create	\N	{"menu":"persetujuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":113}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
83	1	MenuPermission	114	create	\N	{"menu":"arsip","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":114}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
84	1	MenuPermission	115	create	\N	{"menu":"pengajuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":115}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
85	1	MenuPermission	116	create	\N	{"menu":"persetujuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":116}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
86	1	MenuPermission	117	create	\N	{"menu":"arsip","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":117}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
87	1	MenuPermission	118	create	\N	{"menu":"pengajuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":118}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
88	1	MenuPermission	119	create	\N	{"menu":"persetujuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":119}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
89	1	MenuPermission	120	create	\N	{"menu":"arsip","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":120}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
90	1	MenuPermission	121	create	\N	{"menu":"perusahaan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":121}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
91	1	MenuPermission	122	create	\N	{"menu":"area","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":122}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
92	1	MenuPermission	123	create	\N	{"menu":"cabang","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":123}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
93	1	MenuPermission	124	create	\N	{"menu":"delegasi","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":124}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
94	1	MenuPermission	125	create	\N	{"menu":"log_audit","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":125}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
95	1	MenuPermission	126	create	\N	{"menu":"pengajuan","role":"teller","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":126}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
96	1	MenuPermission	127	create	\N	{"menu":"persetujuan","role":"teller","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":127}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
97	1	MenuPermission	128	create	\N	{"menu":"arsip","role":"teller","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":128}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
98	1	MenuPermission	129	create	\N	{"menu":"pengajuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":129}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
99	1	MenuPermission	130	create	\N	{"menu":"persetujuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":130}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
100	1	MenuPermission	131	create	\N	{"menu":"arsip","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":131}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
299	1	\N	\N	login	\N	\N	2026-12-08 10:46:45	natasha_f	Masuk ke aplikasi	POST	/login	127.0.0.1	f
349	25	\N	\N	login	\N	\N	2026-12-08 14:12:00	litan	Masuk ke aplikasi	POST	/login	127.0.0.1	f
101	1	MenuPermission	132	create	\N	{"menu":"pengajuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":132}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
102	1	MenuPermission	133	create	\N	{"menu":"persetujuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":133}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
103	1	MenuPermission	134	create	\N	{"menu":"arsip","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":134}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
104	1	MenuPermission	135	create	\N	{"menu":"pengajuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":135}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
105	1	MenuPermission	136	create	\N	{"menu":"persetujuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":136}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
106	1	MenuPermission	137	create	\N	{"menu":"arsip","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":137}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
107	1	MenuPermission	138	create	\N	{"menu":"pengajuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":138}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
108	1	MenuPermission	139	create	\N	{"menu":"persetujuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":139}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
109	1	MenuPermission	140	create	\N	{"menu":"arsip","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":140}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
110	1	MenuPermission	141	create	\N	{"menu":"pengajuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":141}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
111	1	MenuPermission	142	create	\N	{"menu":"persetujuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":142}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
112	1	MenuPermission	143	create	\N	{"menu":"arsip","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:47","created_at":"2026-11-12 13:08:47","id":143}	2026-11-12 13:08:47	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
113	1	MenuPermission	144	create	\N	{"menu":"pengajuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":144}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
114	1	MenuPermission	145	create	\N	{"menu":"persetujuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":145}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
115	1	MenuPermission	146	create	\N	{"menu":"arsip","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":146}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
116	1	MenuPermission	147	create	\N	{"menu":"pengajuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":147}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
117	1	MenuPermission	148	create	\N	{"menu":"persetujuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":148}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
118	1	MenuPermission	149	create	\N	{"menu":"arsip","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":149}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
119	1	MenuPermission	150	create	\N	{"menu":"pengajuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":150}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
120	1	MenuPermission	151	create	\N	{"menu":"persetujuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":151}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
121	1	MenuPermission	152	create	\N	{"menu":"arsip","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":152}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
122	1	MenuPermission	153	create	\N	{"menu":"pengajuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":153}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
123	1	MenuPermission	154	create	\N	{"menu":"persetujuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":154}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
124	1	MenuPermission	155	create	\N	{"menu":"arsip","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":155}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
125	1	MenuPermission	156	create	\N	{"menu":"pengajuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":156}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
126	1	MenuPermission	157	create	\N	{"menu":"persetujuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":157}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
127	1	MenuPermission	158	create	\N	{"menu":"arsip","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":158}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
128	1	MenuPermission	159	create	\N	{"menu":"pengajuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":159}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
300	1	\N	\N	read	\N	\N	2026-12-08 10:46:46	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
129	1	MenuPermission	160	create	\N	{"menu":"persetujuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":160}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
130	1	MenuPermission	161	create	\N	{"menu":"arsip","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":161}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
131	1	MenuPermission	162	create	\N	{"menu":"perusahaan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":162}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
132	1	MenuPermission	163	create	\N	{"menu":"area","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":163}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
133	1	MenuPermission	164	create	\N	{"menu":"cabang","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":164}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
134	1	MenuPermission	165	create	\N	{"menu":"delegasi","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":165}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
135	1	MenuPermission	166	create	\N	{"menu":"log_audit","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":166}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
136	1	MenuPermission	167	create	\N	{"menu":"pengajuan","role":"teller","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":167}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
137	1	MenuPermission	168	create	\N	{"menu":"persetujuan","role":"teller","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":168}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
138	1	MenuPermission	169	create	\N	{"menu":"arsip","role":"teller","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":169}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
139	1	MenuPermission	170	create	\N	{"menu":"pengajuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":170}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
140	1	MenuPermission	171	create	\N	{"menu":"persetujuan","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":171}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
141	1	MenuPermission	172	create	\N	{"menu":"arsip","role":"penaksir","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":172}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
142	1	MenuPermission	173	create	\N	{"menu":"pengajuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":173}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
143	1	MenuPermission	174	create	\N	{"menu":"persetujuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":174}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
144	1	MenuPermission	175	create	\N	{"menu":"arsip","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":175}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
145	1	MenuPermission	176	create	\N	{"menu":"pengajuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":176}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
146	1	MenuPermission	177	create	\N	{"menu":"persetujuan","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":177}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
147	1	MenuPermission	178	create	\N	{"menu":"arsip","role":"area_manager","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":178}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
148	1	MenuPermission	179	create	\N	{"menu":"pengajuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":179}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
149	1	MenuPermission	180	create	\N	{"menu":"persetujuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":180}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
150	1	MenuPermission	181	create	\N	{"menu":"arsip","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":181}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
151	1	MenuPermission	182	create	\N	{"menu":"pengajuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":182}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
152	1	MenuPermission	183	create	\N	{"menu":"persetujuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":183}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
153	1	MenuPermission	184	create	\N	{"menu":"arsip","role":"direktur_pt","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":184}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
154	1	MenuPermission	185	create	\N	{"menu":"pengajuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":185}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
155	1	MenuPermission	186	create	\N	{"menu":"persetujuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":186}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
156	1	MenuPermission	187	create	\N	{"menu":"arsip","role":"gm_sd","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":187}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
301	1	\N	\N	read	\N	\N	2026-12-08 10:46:48	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
157	1	MenuPermission	188	create	\N	{"menu":"pengajuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":188}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
158	1	MenuPermission	189	create	\N	{"menu":"persetujuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":189}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
159	1	MenuPermission	190	create	\N	{"menu":"arsip","role":"direktur_utama","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":190}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
160	1	MenuPermission	191	create	\N	{"menu":"pengajuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":191}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
161	1	MenuPermission	192	create	\N	{"menu":"persetujuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":192}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
162	1	MenuPermission	193	create	\N	{"menu":"arsip","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":193}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
163	1	MenuPermission	194	create	\N	{"menu":"pengajuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":194}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
164	1	MenuPermission	195	create	\N	{"menu":"persetujuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":195}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
165	1	MenuPermission	196	create	\N	{"menu":"arsip","role":"direktur_bo","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":196}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
166	1	MenuPermission	197	create	\N	{"menu":"pengajuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":197}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
167	1	MenuPermission	198	create	\N	{"menu":"persetujuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":198}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
168	1	MenuPermission	199	create	\N	{"menu":"arsip","role":"user_pusat","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":199}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
169	1	MenuPermission	200	create	\N	{"menu":"pengajuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":200}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
170	1	MenuPermission	201	create	\N	{"menu":"persetujuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":201}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
171	1	MenuPermission	202	create	\N	{"menu":"arsip","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":202}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
172	1	MenuPermission	203	create	\N	{"menu":"perusahaan","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":203}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
173	1	MenuPermission	204	create	\N	{"menu":"area","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":204}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
174	1	MenuPermission	205	create	\N	{"menu":"cabang","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":205}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
175	1	MenuPermission	206	create	\N	{"menu":"delegasi","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":206}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
176	1	MenuPermission	207	create	\N	{"menu":"log_audit","role":"internal_audit","access":"view","updated_at":"2026-11-12 13:08:48","created_at":"2026-11-12 13:08:48","id":207}	2026-11-12 13:08:48	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
177	1	CollateralCategory	7	create	\N	{"name":"Handphone","sort_order":"7","requires_karat":false,"is_active":true,"updated_at":"2026-11-12 13:09:31","created_at":"2026-11-12 13:09:31","id":7}	2026-11-12 13:09:31	natasha_f	Perubahan master CollateralCategory	\N	\N	\N	f
178	1	CollateralCategory	8	create	\N	{"name":"Laptop","sort_order":"8","requires_karat":false,"is_active":true,"updated_at":"2026-11-12 13:09:40","created_at":"2026-11-12 13:09:40","id":8}	2026-11-12 13:09:40	natasha_f	Perubahan master CollateralCategory	\N	\N	\N	f
179	1	StleValue	7	create	\N	{"company_id":"2","value":"2140000","effective_from":"2026-11-12 00:00:00","updated_at":"2026-11-12 13:17:22","created_at":"2026-11-12 13:17:22","id":7}	2026-11-12 13:17:22	natasha_f	Perubahan master StleValue	\N	\N	\N	f
183	1	MenuPermission	208	create	\N	{"menu":"pengajuan","role":"teller","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":208}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
184	1	MenuPermission	209	create	\N	{"menu":"persetujuan","role":"teller","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":209}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
185	1	MenuPermission	210	create	\N	{"menu":"arsip","role":"teller","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":210}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
186	1	MenuPermission	211	create	\N	{"menu":"pengajuan","role":"penaksir","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":211}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
187	1	MenuPermission	212	create	\N	{"menu":"persetujuan","role":"penaksir","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":212}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
350	25	\N	\N	read	\N	\N	2026-12-08 14:12:02	litan	Membuka menu Profil	GET	/profil	127.0.0.1	f
188	1	MenuPermission	213	create	\N	{"menu":"arsip","role":"penaksir","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":213}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
189	1	MenuPermission	214	create	\N	{"menu":"pengajuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":214}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
190	1	MenuPermission	215	create	\N	{"menu":"persetujuan","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":215}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
191	1	MenuPermission	216	create	\N	{"menu":"arsip","role":"kepala_cabang","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":216}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
192	1	MenuPermission	217	create	\N	{"menu":"pengajuan","role":"area_manager","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":217}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
193	1	MenuPermission	218	create	\N	{"menu":"persetujuan","role":"area_manager","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":218}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
194	1	MenuPermission	219	create	\N	{"menu":"arsip","role":"area_manager","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":219}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
195	1	MenuPermission	220	create	\N	{"menu":"pengajuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":220}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
196	1	MenuPermission	221	create	\N	{"menu":"persetujuan","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":221}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
197	1	MenuPermission	222	create	\N	{"menu":"arsip","role":"area_operation_manager","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":222}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
198	1	MenuPermission	223	create	\N	{"menu":"pengajuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":223}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
199	1	MenuPermission	224	create	\N	{"menu":"persetujuan","role":"direktur_pt","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":224}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
200	1	MenuPermission	225	create	\N	{"menu":"arsip","role":"direktur_pt","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":225}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
201	1	MenuPermission	226	create	\N	{"menu":"pengajuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":226}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
202	1	MenuPermission	227	create	\N	{"menu":"persetujuan","role":"gm_sd","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":227}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
203	1	MenuPermission	228	create	\N	{"menu":"arsip","role":"gm_sd","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":228}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
204	1	MenuPermission	229	create	\N	{"menu":"pengajuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":229}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
205	1	MenuPermission	230	create	\N	{"menu":"persetujuan","role":"direktur_utama","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":230}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
206	1	MenuPermission	231	create	\N	{"menu":"arsip","role":"direktur_utama","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":231}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
207	1	MenuPermission	232	create	\N	{"menu":"pengajuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":232}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
208	1	MenuPermission	233	create	\N	{"menu":"persetujuan","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":233}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
209	1	MenuPermission	234	create	\N	{"menu":"arsip","role":"direktur_keuangan","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":234}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
210	1	MenuPermission	235	create	\N	{"menu":"pengajuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":235}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
211	1	MenuPermission	236	create	\N	{"menu":"persetujuan","role":"direktur_bo","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":236}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
212	1	MenuPermission	237	create	\N	{"menu":"arsip","role":"direktur_bo","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":237}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
213	1	MenuPermission	238	create	\N	{"menu":"pengajuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":238}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
214	1	MenuPermission	239	create	\N	{"menu":"persetujuan","role":"user_pusat","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":239}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
215	1	MenuPermission	240	create	\N	{"menu":"arsip","role":"user_pusat","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":240}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
302	1	\N	\N	read	\N	\N	2026-12-08 10:46:51	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
216	1	MenuPermission	241	create	\N	{"menu":"pengajuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":241}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
217	1	MenuPermission	242	create	\N	{"menu":"persetujuan","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":242}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
218	1	MenuPermission	243	create	\N	{"menu":"arsip","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":243}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
219	1	MenuPermission	244	create	\N	{"menu":"perusahaan","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":244}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
220	1	MenuPermission	245	create	\N	{"menu":"area","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":245}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
221	1	MenuPermission	246	create	\N	{"menu":"cabang","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":246}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
222	1	MenuPermission	247	create	\N	{"menu":"delegasi","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":247}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
223	1	MenuPermission	248	create	\N	{"menu":"log_audit","role":"internal_audit","access":"view","updated_at":"2026-11-12 14:23:02","created_at":"2026-11-12 14:23:02","id":248}	2026-11-12 14:23:02	natasha_f	Perubahan master MenuPermission	\N	\N	\N	f
228	1	Product	5	create	\N	{"code":"REM","name":"Rahn Reguler","is_active":true,"updated_at":"2026-11-12 15:28:27","created_at":"2026-11-12 15:28:27","id":5}	2026-11-12 15:28:27	natasha_f	Perubahan master Product	\N	\N	\N	f
229	1	Product	6	create	\N	{"code":"REB","name":"Rahn Emas Berkah","is_active":true,"updated_at":"2026-11-12 15:28:44","created_at":"2026-11-12 15:28:44","id":6}	2026-11-12 15:28:44	natasha_f	Perubahan master Product	\N	\N	\N	f
233	1	AdminFee	433	create	\N	{"company_id":"2","product_id":"2","min_amount":"1","max_amount":"1000000000","fee":"25000","updated_at":"2026-11-25 09:41:03","created_at":"2026-11-25 09:41:03","id":433}	2026-11-25 09:41:03	natasha_f	Perubahan master AdminFee	\N	\N	\N	f
1	1	RateLimit	49	update	{"min_rate":"1.80"}	{"min_rate":"1.9"}	2026-11-12 10:09:46	natasha_f	Perubahan master RateLimit	\N	\N	\N	f
2	1	ApprovalPosition	4	update	{"is_active":true}	{"is_active":false}	2026-11-12 10:28:45	natasha_f	Perubahan master ApprovalPosition	\N	\N	\N	f
4	1	ApprovalPosition	4	update	{"is_active":false}	{"is_active":true}	2026-11-12 10:59:06	natasha_f	Perubahan master ApprovalPosition	\N	\N	\N	f
5	1	ApprovalPosition	5	update	{"rank":3}	{"rank":4}	2026-11-12 10:59:16	natasha_f	Perubahan master ApprovalPosition	\N	\N	\N	f
7	1	CollateralCategory	4	update	{"requires_karat":false}	{"requires_karat":true}	2026-11-12 13:06:55	natasha_f	Perubahan master CollateralCategory	\N	\N	\N	f
180	1	RateLimit	14	update	{"min_rate":"1.70","max_rate":"1.79"}	{"min_rate":"0","max_rate":"0"}	2026-11-12 13:20:28	natasha_f	Perubahan master RateLimit	\N	\N	\N	f
182	1	RateLimit	15	update	{"max_rate":"1.69"}	{"max_rate":"1.79"}	2026-11-12 13:20:40	natasha_f	Perubahan master RateLimit	\N	\N	\N	f
225	1	Product	2	update	{"code":"OPB"}	{"code":"GOB"}	2026-11-12 15:28:01	natasha_f	Perubahan master Product	\N	\N	\N	f
226	1	Product	3	update	{"code":"OPH"}	{"code":"GOH"}	2026-11-12 15:28:10	natasha_f	Perubahan master Product	\N	\N	\N	f
227	1	Product	1	update	{"code":"REG"}	{"code":"GEM"}	2026-11-12 15:28:16	natasha_f	Perubahan master Product	\N	\N	\N	f
6	1	ApprovalPosition	7	delete	{"id":7,"code":"direktur_pt","name":"Direktur PT","rank":3,"roles":["gm_sd"],"is_active":true,"created_at":"2026-11-12T03:49:29.000000Z","updated_at":"2026-11-12T03:49:29.000000Z"}	\N	2026-11-12 10:59:21	natasha_f	Perubahan master ApprovalPosition	\N	\N	\N	f
181	1	RateLimit	14	delete	{"id":14,"company_id":2,"product_id":1,"level":"area_manager","min_rate":"0.00","max_rate":"0.00","created_at":"2026-11-11T08:35:51.000000Z","updated_at":"2026-11-12T06:20:28.000000Z"}	\N	2026-11-12 13:20:33	natasha_f	Perubahan master RateLimit	\N	\N	\N	f
303	1	\N	\N	read	\N	\N	2026-12-08 10:47:07	natasha_f	Membuka menu Log Audit	GET	/master/log-audit	127.0.0.1	f
327	23	User	23	update	{"signature_path":null}	{"signature_path":"user-signatures\\/c463b9eb-55c3-4de5-9d6f-901878998485.png"}	2026-12-08 13:22:46	delis_m	Mengunggah tanda tangan tersimpan	POST	/profil/tanda-tangan	127.0.0.1	f
351	25	User	25	update	{"password":"*****","must_change_password":true,"password_changed_at":null}	{"password":"*****","must_change_password":false,"password_changed_at":"2026-12-08 14:12:48"}	2026-12-08 14:12:49	litan	Mengganti kata sandi	PUT	/profil/password	127.0.0.1	t
373	1	\N	\N	read	\N	\N	2026-12-10 08:40:07	natasha_f	Membuka Dashboard	GET	/	127.0.0.1	f
\.


--
-- Data for Name: branches; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.branches (id, company_id, area_id, code, name, address, created_at, updated_at) FROM stdin;
3	2	3	A01000	HO GCDA	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
4	2	3	A01001	Cabang Bandung - Rancamanyar	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
5	2	3	A01002	Cabang Kopo Sayati	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
6	2	3	A01003	Cabang Ciwidey	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
7	2	3	A01004	Cabang Cibaduyut	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
8	2	4	A01005	Cabang Banjarsari	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
9	2	4	A01006	Cabang Pangandaran - Parigi	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
10	2	4	A01007	Cabang Tasikmalaya - Mall Mayasari	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
11	2	5	A01008	Cabang Bogor - Pasar Anyar	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
12	2	5	A01009	Cabang Depok	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
13	2	6	A01010	Cabang Plered	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
14	2	6	A01011	Cabang Subang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
15	2	6	A01012	Cabang Pamanukan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
16	2	6	A01013	Cabang Arjawinangun	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
17	2	5	A01014	Cabang Cibinong	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
18	2	4	A01015	Cabang Banjar Patroman	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
19	2	3	A01016	Cabang Pasir Kaliki	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
20	2	3	A01017	Cabang Soreang Syariah	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
21	2	6	A01018	Cabang Patrol Indramayu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
22	2	6	A01019	Cabang Jatibarang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
23	2	4	A01020	Cabang Sumedang Syariah	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
24	6	7	A02000	HO GTAM	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
25	6	7	A02001	Cabang Lenteng	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
26	6	7	A02002	Cabang Perenduan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
27	6	7	A02003	Cabang Guluk Guluk	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
28	6	7	A02004	Cabang Talango	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
29	6	7	A02005	Cabang Ganding	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
30	6	7	A02006	Cabang Pakong	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
31	6	8	A02007	Cabang Sumenep Diponegoro	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
32	6	8	A02008	Cabang Ambunten	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
33	6	8	A02009	Cabang Pasongsongan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
34	6	8	A02010	Cabang Pasar Anom	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
35	6	8	A02011	Cabang Pasean	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
36	6	8	A02012	Cabang Waru	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
37	6	9	A02013	Cabang Pamekasan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
38	6	9	A02014	Cabang Banyuates	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
39	6	9	A02015	Cabang Pamekasan Trunojoyo	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
40	6	9	A02016	Cabang Ketapang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
41	6	9	A02017	Cabang Tamberu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
42	6	9	A02018	Cabang Tanjung Bumi	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
43	6	10	A02019	Cabang Camplong	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
44	6	10	A02020	Cabang Omben	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
45	6	10	A02021	Cabang Pegantenan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
46	6	10	A02022	Cabang Sampang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
47	6	10	A02023	Cabang Sreseh	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
48	6	10	A02024	Cabang Tanjung	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
49	6	11	A02025	Cabang Kwanyar	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
50	6	12	A02026	Cabang Kamal	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
51	6	12	A02027	Cabang Bangkalan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
52	6	12	A02028	Cabang Klampis	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
53	6	12	A02029	Cabang Arosbaya	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
54	6	12	A02030	Cabang Sepulu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
55	6	12	A02031	Cabang Kombangan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
56	6	13	A02032	Cabang Sidotopo Wetan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
57	6	13	A02034	Cabang Malang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
58	6	13	A02035	Cabang Bungurasih	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
59	6	13	A02036	Cabang Pogot	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
60	6	13	A02037	Cabang Sangkapura	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
61	6	13	A02038	Cabang Tulangan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
62	6	11	A02039	Cabang Blega	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
63	6	10	A02040	Cabang Kedungdung	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
64	6	10	A02041	Cabang Palengaan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
65	6	11	A02042	Cabang Burneh	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
66	6	11	A02043	Cabang Tanah Merah	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
67	6	7	A02044	Cabang Saronggi	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
68	6	11	A02045	Cabang Torjun	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
69	6	13	A02046	Cabang Kepanjen	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
70	5	14	A03000	HO GCTA	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
71	5	14	A03001	Cabang Renteng	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
72	5	14	A03002	Cabang Bonder	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
73	5	14	A03003	Cabang Gerung	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
74	5	14	A03004	Cabang Kediri	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
75	5	14	A03005	Cabang Penunjak	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
76	5	14	A03006	Cabang Sengkol	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
77	5	15	A03007	Cabang Rensing	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
78	5	15	A03008	Cabang Cakra	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
79	5	15	A03009	Cabang Kebonroek	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
80	5	15	A03010	Cabang Mujur	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
81	5	15	A03011	Cabang Sakra	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
82	5	15	A03012	Cabang Selong	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
83	5	16	A03013	Cabang Belo	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
84	5	16	A03014	Cabang Bolosila	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
85	5	16	A03015	Cabang Dompu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
86	5	16	A03016	Cabang Pane	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
87	5	16	A03017	Cabang Sape	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
88	5	16	A03018	Cabang Sumi	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
89	5	16	A03019	Cabang Tangga Monta	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
90	5	16	A03020	Cabang Tente	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
91	5	16	A03021	Cabang Wera	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
92	5	15	A03022	Cabang Keruak	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
93	5	15	A03023	Cabang Tanjung Luar	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
94	5	15	A03024	Cabang Lepak	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
95	5	14	A03025	Cabang Dermaji	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
96	5	14	A03026	Cabang Pringgerate	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
97	5	14	A03027	Cabang Kuripan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
98	5	15	A03028	Cabang Aikmel	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
99	5	15	A03029	Cabang Pringgabaya	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
100	5	16	A03030	Cabang Manggalewa	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
101	5	14	A03031	Cabang Puyung	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
102	5	17	A03032	Cabang Utan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
103	5	17	A03033	Cabang Moyo Hilir	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
104	5	17	A03034	Cabang Langam	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
105	5	14	A03035	Cabang Darek	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
106	5	15	A03036	Cabang Kotaraja	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
107	5	15	A03037	Cabang Ganti	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
108	5	17	A03038	Cabang Plampang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
109	5	15	A03039	Cabang Masbagik	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
110	5	16	A03040	Cabang Huu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
111	5	16	A03041	Cabang Woja	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
112	5	17	A03042	Cabang Empang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
113	3	18	A04000	HO GCAM	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
114	3	18	A04001	Cabang Oesapa	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
115	3	18	A04002	Cabang Sikumana	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
116	3	18	A04003	Cabang Oebobo	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
117	3	18	A04004	Cabang Tode Kisar	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
118	3	18	A04005	Cabang Oesao	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
119	3	19	A04006	Cabang Maumere	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
120	3	19	A04007	Cabang Wolomarang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
121	3	19	A04008	Cabang Kewapante	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
122	3	18	A04009	Cabang Alak	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
123	3	19	A04010	Cabang Nita	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
124	4	20	A05000	HO GJRM	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
125	4	20	A05001	Cabang Tanjung Duren	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
126	4	20	A05002	Cabang Jakarta - Pasar Minggu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
127	4	20	A05003	Cabang Jakarta - Kemayoran	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
128	4	20	A05004	Cabang Jakarta - Cililitan	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
129	4	20	A99999	Cabang Lawu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
130	1	21	C01000	HO GHTS	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
131	1	21	C01001	Cabang Panakukang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
132	1	22	C01002	Cabang Sidrap	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
133	1	21	C01003	Cabang Daya	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
134	1	21	C01004	Cabang Sungguminasa	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
135	1	23	C01005	Cabang Tamalatea	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
136	1	22	C01006	Cabang Rappang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
137	1	24	C01007	Cabang Pangkep	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
138	1	23	C01008	Cabang Bangkala	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
139	1	21	C01009	Cabang Takalar	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
140	1	23	C01010	Cabang Bantaeng	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
141	1	23	C01011	Cabang Jeneponto	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
142	1	22	C01012	Cabang Pare - Pare	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
143	1	24	C01013	Cabang Segeri	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
144	1	22	C01014	Cabang Pinrang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
145	1	24	C01015	Cabang Carangki	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
146	1	24	C01016	Cabang Marang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
147	1	24	C01017	Cabang Barru	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
148	1	21	C01018	Cabang Sombaopu	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
149	1	21	C01019	Cabang Galesong	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
150	1	24	C01020	Cabang Pasar Sentral Pangkep	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
151	1	23	C01021	Cabang Tolo	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
152	1	23	C01022	Cabang Tarowang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
153	1	22	C01023	Cabang Tanru Tedong	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
154	1	22	C01024	Cabang Kariango	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
155	1	21	C01025	Cabang Cikoang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
156	1	24	C01026	Cabang Tambua	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
157	1	24	C01027	Cabang Takkalasi	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
158	3	19	A04011	Cabang Nangalimang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
159	5	14	A03043	Cabang Janapria	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
160	6	11	A02047	Cabang Socah	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
161	1	24	C01028	Cabang Labakkang	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
162	5	17	A03044	Cabang Alas	\N	2026-11-11 16:45:40	2026-11-11 16:45:40
\.


--
-- Data for Name: collateral_categories; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.collateral_categories (id, name, requires_karat, sort_order, created_at, updated_at, is_active, is_precious_metal) FROM stdin;
5	Perhiasan non produk Hartadinata 16-23 karat	t	5	2026-11-11 15:35:51	2026-11-11 15:35:51	t	f
6	Perhiasan non produk Hartadinata < 16 karat	t	6	2026-11-11 15:35:51	2026-11-11 15:35:51	t	f
4	Perhiasan produk Hartadinata	t	4	2026-11-11 15:35:51	2026-11-12 13:06:55	t	f
7	Handphone	f	7	2026-11-12 13:09:31	2026-11-12 13:09:31	t	f
8	Laptop	f	8	2026-11-12 13:09:40	2026-11-12 13:09:40	t	f
1	LM Emasku, LM Emasku Anabul, LM BSI Gold	f	1	2026-11-11 15:35:51	2026-11-11 15:35:51	t	t
2	LM Antam, LM Emaskita, Perhiasan Kencana Hartadinata	f	2	2026-11-11 15:35:51	2026-11-11 15:35:51	t	t
3	LM non produk Hartadinata/Antam	f	3	2026-11-11 15:35:51	2026-11-11 15:35:51	t	t
\.


--
-- Data for Name: companies; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.companies (id, code, name, address, logo_path, logo_color, director_has_access, is_active, created_at, updated_at, erp_code) FROM stdin;
3	GCAM	PT. Gadai Cahaya Abadi Mulia	\N	logos/Szisv9HpHota7YeRn57PWhy6nGtfuTEKEn0oDhZ9.png	#2e8b57	t	t	2026-11-11 15:35:51	2026-11-12 11:16:43	A04
5	GCTA	PT. Gadai Cahaya Terang Abadi	\N	logos/aT4lwViJwu0jSbzH3hSybsSMn3VIvVChg8FI1R92.png	#c0392b	t	t	2026-11-11 15:35:51	2026-11-12 11:16:56	A03
2	GCDA	PT. Gadai Cahaya Dana Abadi	\N	logos/smq5szoZqtEiE0h3SHYO7cVAuxhrPDMlEGOPit1r.png	#1f6fb2	t	t	2026-11-11 15:35:51	2026-11-12 11:17:02	A01
1	GHTS	PT. Gadai Hartadinata Terang Sejati	\N	logos/X9v3qoayjfAWM0VNVHVQuuF0s4q4yT12ios356V8.png	#b08934	t	t	2026-11-11 15:35:51	2026-11-12 11:17:14	C01
4	GJRM	PT. Gadai Jaya Raya Mulia	\N	logos/t7MgXm9VrW76WjzzYVRhQLtdQXzX1gU64VsJC9Rh.png	#8e44ad	t	t	2026-11-11 15:35:51	2026-11-12 11:17:23	A05
6	GTAM	PT. Gadai Terang Abadi Mulia	\N	logos/iZVUv9VJrzTN7kJw1PGxF3jp8I37VxowpHopt8Gz.png	#16a085	t	t	2026-11-11 15:35:51	2026-11-12 11:17:31	A02
\.


--
-- Data for Name: delegations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.delegations (id, from_user_id, to_user_id, starts_on, ends_on, reason, created_by, created_at, updated_at) FROM stdin;
2	19	18	2026-12-04	2026-12-07	cuti tahunan	1	2026-12-04 10:37:34	2026-12-04 10:37:34
\.


--
-- Data for Name: loan_limits; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.loan_limits (id, company_id, product_id, level, min_amount, max_amount, created_at, updated_at) FROM stdin;
1	1	1	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
2	1	1	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
3	1	1	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
4	1	1	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
5	1	1	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
6	1	2	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
7	1	2	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
8	1	2	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
9	1	2	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
10	1	2	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
11	1	3	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
12	1	3	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
13	1	3	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
14	1	3	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
15	1	3	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
16	1	4	kepala_cabang	0.00	3000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
17	1	4	area_manager	3000001.00	10000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
18	1	4	gm	10000001.00	15000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
19	1	4	direktur_utama	15000001.00	20000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
20	1	4	direktur_utama_keuangan	20000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
21	2	1	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
22	2	1	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
23	2	1	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
24	2	1	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
25	2	1	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
26	2	2	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
27	2	2	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
28	2	2	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
29	2	2	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
30	2	2	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
31	2	3	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
32	2	3	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
33	2	3	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
34	2	3	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
35	2	3	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
36	2	4	kepala_cabang	0.00	3000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
37	2	4	area_manager	3000001.00	10000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
38	2	4	gm	10000001.00	15000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
39	2	4	direktur_utama	15000001.00	20000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
40	2	4	direktur_utama_keuangan	20000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
41	3	1	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
42	3	1	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
43	3	1	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
44	3	1	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
45	3	1	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
46	3	2	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
47	3	2	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
48	3	2	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
49	3	2	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
50	3	2	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
51	3	3	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
52	3	3	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
53	3	3	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
54	3	3	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
55	3	3	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
56	3	4	kepala_cabang	0.00	3000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
57	3	4	area_manager	3000001.00	10000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
58	3	4	gm	10000001.00	15000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
59	3	4	direktur_utama	15000001.00	20000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
60	3	4	direktur_utama_keuangan	20000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
61	4	1	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
62	4	1	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
63	4	1	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
64	4	1	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
65	4	1	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
66	4	2	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
67	4	2	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
68	4	2	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
69	4	2	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
70	4	2	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
71	4	3	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
72	4	3	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
73	4	3	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
74	4	3	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
75	4	3	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
76	4	4	kepala_cabang	0.00	3000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
77	4	4	area_manager	3000001.00	10000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
78	4	4	gm	10000001.00	15000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
79	4	4	direktur_utama	15000001.00	20000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
80	4	4	direktur_utama_keuangan	20000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
81	5	1	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
82	5	1	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
83	5	1	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
84	5	1	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
85	5	1	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
86	5	2	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
87	5	2	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
88	5	2	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
89	5	2	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
90	5	2	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
91	5	3	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
92	5	3	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
93	5	3	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
94	5	3	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
95	5	3	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
96	5	4	kepala_cabang	0.00	3000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
97	5	4	area_manager	3000001.00	10000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
98	5	4	gm	10000001.00	15000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
99	5	4	direktur_utama	15000001.00	20000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
100	5	4	direktur_utama_keuangan	20000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
101	6	1	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
102	6	1	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
103	6	1	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
104	6	1	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
105	6	1	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
106	6	2	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
107	6	2	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
108	6	2	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
109	6	2	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
110	6	2	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
111	6	3	kepala_cabang	0.00	25000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
112	6	3	area_manager	25000001.00	75000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
113	6	3	gm	75000001.00	150000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
114	6	3	direktur_utama	150000001.00	250000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
115	6	3	direktur_utama_keuangan	250000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
116	6	4	kepala_cabang	0.00	3000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
117	6	4	area_manager	3000001.00	10000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
118	6	4	gm	10000001.00	15000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
119	6	4	direktur_utama	15000001.00	20000000.00	2026-11-11 15:35:51	2026-11-11 15:35:51
120	6	4	direktur_utama_keuangan	20000001.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
\.


--
-- Data for Name: ltv_limits; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.ltv_limits (id, company_id, collateral_category_id, level, min_ltv, max_ltv, created_at, updated_at) FROM stdin;
1	1	1	kepala_cabang	0.00	98.00	2026-11-11 15:35:51	2026-11-11 15:35:51
2	1	1	gm_direktur_utama	98.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
3	1	2	kepala_cabang	0.00	96.00	2026-11-11 15:35:51	2026-11-11 15:35:51
4	1	2	gm_direktur_utama	96.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
5	1	3	kepala_cabang	0.00	93.00	2026-11-11 15:35:51	2026-11-11 15:35:51
6	1	3	gm_direktur_utama	93.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
7	1	4	kepala_cabang	0.00	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
8	1	4	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
9	1	5	kepala_cabang	0.00	88.00	2026-11-11 15:35:51	2026-11-11 15:35:51
10	1	5	area_manager	88.01	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
11	1	5	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
12	1	6	kepala_cabang	0.00	83.00	2026-11-11 15:35:51	2026-11-11 15:35:51
13	1	6	area_manager	83.01	85.00	2026-11-11 15:35:51	2026-11-11 15:35:51
14	1	6	gm_direktur_utama	85.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
15	2	1	kepala_cabang	0.00	98.00	2026-11-11 15:35:51	2026-11-11 15:35:51
16	2	1	gm_direktur_utama	98.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
17	2	2	kepala_cabang	0.00	96.00	2026-11-11 15:35:51	2026-11-11 15:35:51
18	2	2	gm_direktur_utama	96.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
19	2	3	kepala_cabang	0.00	93.00	2026-11-11 15:35:51	2026-11-11 15:35:51
20	2	3	gm_direktur_utama	93.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
21	2	4	kepala_cabang	0.00	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
22	2	4	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
23	2	5	kepala_cabang	0.00	88.00	2026-11-11 15:35:51	2026-11-11 15:35:51
24	2	5	area_manager	88.01	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
25	2	5	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
26	2	6	kepala_cabang	0.00	83.00	2026-11-11 15:35:51	2026-11-11 15:35:51
27	2	6	area_manager	83.01	85.00	2026-11-11 15:35:51	2026-11-11 15:35:51
28	2	6	gm_direktur_utama	85.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
29	3	1	kepala_cabang	0.00	98.00	2026-11-11 15:35:51	2026-11-11 15:35:51
30	3	1	gm_direktur_utama	98.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
31	3	2	kepala_cabang	0.00	96.00	2026-11-11 15:35:51	2026-11-11 15:35:51
32	3	2	gm_direktur_utama	96.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
33	3	3	kepala_cabang	0.00	93.00	2026-11-11 15:35:51	2026-11-11 15:35:51
34	3	3	gm_direktur_utama	93.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
35	3	4	kepala_cabang	0.00	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
36	3	4	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
37	3	5	kepala_cabang	0.00	88.00	2026-11-11 15:35:51	2026-11-11 15:35:51
38	3	5	area_manager	88.01	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
39	3	5	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
40	3	6	kepala_cabang	0.00	83.00	2026-11-11 15:35:51	2026-11-11 15:35:51
41	3	6	area_manager	83.01	85.00	2026-11-11 15:35:51	2026-11-11 15:35:51
42	3	6	gm_direktur_utama	85.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
43	4	1	kepala_cabang	0.00	98.00	2026-11-11 15:35:51	2026-11-11 15:35:51
44	4	1	gm_direktur_utama	98.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
45	4	2	kepala_cabang	0.00	96.00	2026-11-11 15:35:51	2026-11-11 15:35:51
46	4	2	gm_direktur_utama	96.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
47	4	3	kepala_cabang	0.00	93.00	2026-11-11 15:35:51	2026-11-11 15:35:51
48	4	3	gm_direktur_utama	93.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
49	4	4	kepala_cabang	0.00	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
50	4	4	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
51	4	5	kepala_cabang	0.00	88.00	2026-11-11 15:35:51	2026-11-11 15:35:51
52	4	5	area_manager	88.01	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
53	4	5	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
54	4	6	kepala_cabang	0.00	83.00	2026-11-11 15:35:51	2026-11-11 15:35:51
55	4	6	area_manager	83.01	85.00	2026-11-11 15:35:51	2026-11-11 15:35:51
56	4	6	gm_direktur_utama	85.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
57	5	1	kepala_cabang	0.00	98.00	2026-11-11 15:35:51	2026-11-11 15:35:51
58	5	1	gm_direktur_utama	98.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
59	5	2	kepala_cabang	0.00	96.00	2026-11-11 15:35:51	2026-11-11 15:35:51
60	5	2	gm_direktur_utama	96.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
61	5	3	kepala_cabang	0.00	93.00	2026-11-11 15:35:51	2026-11-11 15:35:51
62	5	3	gm_direktur_utama	93.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
63	5	4	kepala_cabang	0.00	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
64	5	4	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
65	5	5	kepala_cabang	0.00	88.00	2026-11-11 15:35:51	2026-11-11 15:35:51
66	5	5	area_manager	88.01	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
67	5	5	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
68	5	6	kepala_cabang	0.00	83.00	2026-11-11 15:35:51	2026-11-11 15:35:51
69	5	6	area_manager	83.01	85.00	2026-11-11 15:35:51	2026-11-11 15:35:51
70	5	6	gm_direktur_utama	85.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
71	6	1	kepala_cabang	0.00	98.00	2026-11-11 15:35:51	2026-11-11 15:35:51
72	6	1	gm_direktur_utama	98.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
73	6	2	kepala_cabang	0.00	96.00	2026-11-11 15:35:51	2026-11-11 15:35:51
74	6	2	gm_direktur_utama	96.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
75	6	3	kepala_cabang	0.00	93.00	2026-11-11 15:35:51	2026-11-11 15:35:51
76	6	3	gm_direktur_utama	93.01	110.00	2026-11-11 15:35:51	2026-11-11 15:35:51
77	6	4	kepala_cabang	0.00	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
78	6	4	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
79	6	5	kepala_cabang	0.00	88.00	2026-11-11 15:35:51	2026-11-11 15:35:51
80	6	5	area_manager	88.01	90.00	2026-11-11 15:35:51	2026-11-11 15:35:51
81	6	5	gm_direktur_utama	90.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
82	6	6	kepala_cabang	0.00	83.00	2026-11-11 15:35:51	2026-11-11 15:35:51
83	6	6	area_manager	83.01	85.00	2026-11-11 15:35:51	2026-11-11 15:35:51
84	6	6	gm_direktur_utama	85.01	100.00	2026-11-11 15:35:51	2026-11-11 15:35:51
\.


--
-- Data for Name: menu_permissions; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.menu_permissions (id, menu, role, access, created_at, updated_at) FROM stdin;
208	pengajuan	teller	view	2026-11-12 14:23:02	2026-11-12 14:23:02
209	persetujuan	teller	view	2026-11-12 14:23:02	2026-11-12 14:23:02
210	arsip	teller	view	2026-11-12 14:23:02	2026-11-12 14:23:02
211	pengajuan	penaksir	view	2026-11-12 14:23:02	2026-11-12 14:23:02
212	persetujuan	penaksir	view	2026-11-12 14:23:02	2026-11-12 14:23:02
213	arsip	penaksir	view	2026-11-12 14:23:02	2026-11-12 14:23:02
214	pengajuan	kepala_cabang	view	2026-11-12 14:23:02	2026-11-12 14:23:02
215	persetujuan	kepala_cabang	view	2026-11-12 14:23:02	2026-11-12 14:23:02
216	arsip	kepala_cabang	view	2026-11-12 14:23:02	2026-11-12 14:23:02
217	pengajuan	area_manager	view	2026-11-12 14:23:02	2026-11-12 14:23:02
218	persetujuan	area_manager	view	2026-11-12 14:23:02	2026-11-12 14:23:02
219	arsip	area_manager	view	2026-11-12 14:23:02	2026-11-12 14:23:02
220	pengajuan	area_operation_manager	view	2026-11-12 14:23:02	2026-11-12 14:23:02
221	persetujuan	area_operation_manager	view	2026-11-12 14:23:02	2026-11-12 14:23:02
222	arsip	area_operation_manager	view	2026-11-12 14:23:02	2026-11-12 14:23:02
223	pengajuan	direktur_pt	view	2026-11-12 14:23:02	2026-11-12 14:23:02
224	persetujuan	direktur_pt	view	2026-11-12 14:23:02	2026-11-12 14:23:02
225	arsip	direktur_pt	view	2026-11-12 14:23:02	2026-11-12 14:23:02
226	pengajuan	gm_sd	view	2026-11-12 14:23:02	2026-11-12 14:23:02
227	persetujuan	gm_sd	view	2026-11-12 14:23:02	2026-11-12 14:23:02
228	arsip	gm_sd	view	2026-11-12 14:23:02	2026-11-12 14:23:02
229	pengajuan	direktur_utama	view	2026-11-12 14:23:02	2026-11-12 14:23:02
230	persetujuan	direktur_utama	view	2026-11-12 14:23:02	2026-11-12 14:23:02
231	arsip	direktur_utama	view	2026-11-12 14:23:02	2026-11-12 14:23:02
232	pengajuan	direktur_keuangan	view	2026-11-12 14:23:02	2026-11-12 14:23:02
233	persetujuan	direktur_keuangan	view	2026-11-12 14:23:02	2026-11-12 14:23:02
234	arsip	direktur_keuangan	view	2026-11-12 14:23:02	2026-11-12 14:23:02
235	pengajuan	direktur_bo	view	2026-11-12 14:23:02	2026-11-12 14:23:02
236	persetujuan	direktur_bo	view	2026-11-12 14:23:02	2026-11-12 14:23:02
237	arsip	direktur_bo	view	2026-11-12 14:23:02	2026-11-12 14:23:02
238	pengajuan	user_pusat	view	2026-11-12 14:23:02	2026-11-12 14:23:02
239	persetujuan	user_pusat	view	2026-11-12 14:23:02	2026-11-12 14:23:02
240	arsip	user_pusat	view	2026-11-12 14:23:02	2026-11-12 14:23:02
241	pengajuan	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
242	persetujuan	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
243	arsip	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
244	perusahaan	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
245	area	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
246	cabang	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
247	delegasi	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
248	log_audit	internal_audit	view	2026-11-12 14:23:02	2026-11-12 14:23:02
249	biaya_admin	internal_audit	view	2026-11-19 11:02:01	2026-11-19 11:02:01
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000000_create_users_table	1
2	0001_01_01_000001_create_cache_table	1
3	0001_01_01_000002_create_jobs_table	1
4	2026_11_11_000001_create_smart_tables	1
5	2026_11_12_000001_add_erp_codes_to_companies_and_areas	2
6	2026_11_12_000002_create_approval_positions_and_master_permissions	3
7	2026_11_12_000003_create_menu_permissions_table	4
8	2026_11_13_000001_create_submission_collaterals_and_master_products	5
9	2026_11_13_000002_add_weight_and_max_karat_to_submission_collaterals	6
10	2026_11_13_000003_add_quantity_unit_gross_weight_to_submission_collaterals	7
11	2026_11_13_000004_add_secondary_position_to_users	8
12	2026_11_13_000005_add_archive_reminded_at_to_submissions	9
13	2026_11_17_000001_drop_email_from_users	10
14	2026_11_17_000002_add_performance_indexes	11
15	2026_11_19_000001_create_admin_fees_and_admin_fee_deviation	12
16	2026_11_19_000002_seed_admin_fees_for_regular_gold_product	13
17	2026_11_19_000003_apply_admin_fees_to_se_018_products	14
18	2026_11_19_000004_create_submission_active_loans_table	15
19	2026_12_04_000001_add_activity_columns_to_audit_logs_table	16
20	2026_12_07_115541_add_is_precious_metal_to_collateral_categories_table	17
21	2026_12_08_104126_add_signature_path_to_users_table	18
22	2026_12_08_114101_add_password_policy_columns	19
23	2026_12_08_131122_add_company_director_signers	20
\.


--
-- Data for Name: notifications; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.notifications (id, type, notifiable_type, notifiable_id, data, read_at, created_at, updated_at) FROM stdin;
96c68533-bafd-4e88-a253-1ac4f0a5be37	App\\Notifications\\SubmissionNotification	App\\Models\\User	22	{"submission_id":1,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/001 dari Cabang Kopo Sayati menunggu persetujuan Area Manager.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/1"}	2026-11-12 13:30:18	2026-11-12 13:25:59	2026-11-12 13:30:18
de0c6679-2220-4292-8beb-1c53757bdc95	App\\Notifications\\SubmissionNotification	App\\Models\\User	18	{"submission_id":1,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/001 dari Cabang Kopo Sayati menunggu persetujuan Direktur PT GCDA.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/1"}	2026-11-12 13:30:59	2026-11-12 13:30:03	2026-11-12 13:30:59
58deedc8-0c99-469c-861b-29a36691f095	App\\Notifications\\SubmissionNotification	App\\Models\\User	20	{"submission_id":1,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/001 dari Cabang Kopo Sayati menunggu persetujuan Direktur Utama.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/1"}	2026-11-12 13:37:24	2026-11-12 13:35:09	2026-11-12 13:37:24
099a7199-22f3-44fe-870f-1d4b2db4c5f0	App\\Notifications\\SubmissionNotification	App\\Models\\User	23	{"submission_id":1,"title":"Pengajuan disetujui","message":"DEV\\/2611\\/A01002\\/001 sudah disetujui. PDF final siap diunduh.","kind":"success","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/1"}	2026-11-12 13:39:32	2026-11-12 13:38:25	2026-11-12 13:39:32
dc8fa6f2-763a-4d09-af9f-12e6df7af071	App\\Notifications\\SubmissionNotification	App\\Models\\User	22	{"submission_id":2,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/002 dari Cabang Kopo Sayati menunggu persetujuan Area Manager.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/2"}	\N	2026-11-12 16:00:45	2026-11-12 16:00:45
40a953d3-8936-4c19-9da3-7d3e0c6b5a81	App\\Notifications\\SubmissionNotification	App\\Models\\User	18	{"submission_id":2,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/002 dari Cabang Kopo Sayati menunggu persetujuan Direktur PT GCDA.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/2"}	2026-11-12 16:20:35	2026-11-12 16:15:19	2026-11-12 16:20:35
03c21db5-6bc8-43b3-98ce-ec994a979654	App\\Notifications\\SubmissionNotification	App\\Models\\User	19	{"submission_id":2,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/002 dari Cabang Kopo Sayati menunggu persetujuan GM Sales & Distribution.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/2"}	2026-11-12 16:25:02	2026-11-12 16:23:36	2026-11-12 16:25:02
dcc4ae0d-d74c-40a4-af88-7ba028c9ed19	App\\Notifications\\SubmissionNotification	App\\Models\\User	19	{"submission_id":1,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/001 dari Cabang Kopo Sayati menunggu persetujuan GM Sales & Distribution.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/1"}	2026-11-12 16:25:02	2026-11-12 13:31:54	2026-11-12 16:25:02
deda1f32-75ac-4701-913b-a1c3e66538e5	App\\Notifications\\SubmissionNotification	App\\Models\\User	20	{"submission_id":2,"title":"Menunggu persetujuan Anda","message":"DEV\\/2611\\/A01002\\/002 dari Cabang Kopo Sayati menunggu persetujuan Direktur Utama.","kind":"action","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/2"}	2026-11-12 16:25:48	2026-11-12 16:24:53	2026-11-12 16:25:48
c5fe3b9c-684f-4afe-a95d-8d3f1572abd2	App\\Notifications\\SubmissionNotification	App\\Models\\User	23	{"submission_id":2,"title":"Pengajuan disetujui","message":"DEV\\/2611\\/A01002\\/002 sudah disetujui. PDF final siap diunduh.","kind":"success","url":"http:\\/\\/127.0.0.1:8000\\/pengajuan\\/2"}	2026-11-12 16:28:35	2026-11-12 16:25:43	2026-11-12 16:28:35
f3c4e023-ff34-493c-a673-9b935d56000d	App\\Notifications\\SubmissionNotification	App\\Models\\User	23	{"submission_id":2,"title":"Arsip belum diunduh","message":"Dokumen final DEV\\/2611\\/A01002\\/002 (Disetujui) belum diunduh. Unduh PDF-nya dari menu Arsip.","kind":"warning","url":"http:\\/\\/localhost:8000\\/pengajuan\\/2"}	2026-11-17 13:08:35	2026-11-13 09:39:44	2026-11-17 13:08:35
ce464ce1-787f-4657-9052-580b5debf021	App\\Notifications\\SubmissionNotification	App\\Models\\User	22	{"submission_id":3,"title":"Menunggu persetujuan Anda","message":"DEV\\/2612\\/A01002\\/001 dari Cabang Kopo Sayati menunggu persetujuan Area Manager.","kind":"action","url":"http:\\/\\/localhost:8000\\/pengajuan\\/3"}	2026-12-04 10:21:57	2026-12-04 10:21:15	2026-12-04 10:21:57
940c4e77-52dd-4276-a52d-57c057896c7d	App\\Notifications\\SubmissionNotification	App\\Models\\User	23	{"submission_id":3,"title":"Pengajuan disetujui","message":"DEV\\/2612\\/A01002\\/001 sudah disetujui. PDF final siap diunduh.","kind":"success","url":"http:\\/\\/localhost:8000\\/pengajuan\\/3"}	2026-12-07 09:52:29	2026-12-04 10:27:49	2026-12-07 09:52:29
9062303a-004a-4ba0-9d99-eebfa9a4ad1b	App\\Notifications\\PasswordChangedNotification	App\\Models\\User	25	{"title":"Kata sandi direset Admin","message":"Kata sandi akun Anda direset Admin pada 08 Desember 2026 14:11. Ganti kata sandi sementara tersebut saat masuk berikutnya.","kind":"warning","url":"http:\\/\\/localhost:8000\\/profil"}	\N	2026-12-08 14:11:39	2026-12-08 14:11:39
98ab8724-02ad-4d94-a935-f48080a85aa9	App\\Notifications\\PasswordChangedNotification	App\\Models\\User	25	{"title":"Kata sandi berhasil diubah","message":"Kata sandi akun Anda diubah pada 08 Desember 2026 14:12 dari alamat IP 127.0.0.1. Jika bukan Anda, segera hubungi Admin.","kind":"warning","url":"http:\\/\\/localhost:8000\\/profil"}	2026-12-08 14:48:00	2026-12-08 14:12:49	2026-12-08 14:48:00
fc364b1b-d7a1-4b83-8b11-b954e6ce6156	App\\Notifications\\PasswordChangedNotification	App\\Models\\User	23	{"title":"Kata sandi berhasil diubah","message":"Kata sandi akun Anda diubah pada 08 Desember 2026 13:24 dari alamat IP 127.0.0.1. Jika bukan Anda, segera hubungi Admin.","kind":"warning","url":"http:\\/\\/localhost:8000\\/profil"}	2026-12-10 08:40:48	2026-12-08 13:24:47	2026-12-10 08:40:48
ec06ddc7-55cd-4d4d-b3c7-26d0113e2f7c	App\\Notifications\\PasswordChangedNotification	App\\Models\\User	1	{"title":"Kata sandi berhasil diubah","message":"Kata sandi akun Anda diubah pada 10 Desember 2026 08:48 dari alamat IP 127.0.0.1. Jika bukan Anda, segera hubungi Admin.","kind":"warning","url":"http:\\/\\/localhost:8000\\/profil"}	\N	2026-12-10 08:48:16	2026-12-10 08:48:16
\.


--
-- Data for Name: products; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.products (id, code, name, created_at, updated_at, is_active) FROM stdin;
4	GEL	Gadai Elektronik	2026-11-11 15:35:51	2026-11-12 15:27:53	t
2	GOB	Gadai Opsi Bulanan	2026-11-11 15:35:51	2026-11-12 15:28:01	t
3	GOH	Gadai Opsi Hartadinata	2026-11-11 15:35:51	2026-11-12 15:28:10	t
7	ROH	Rahn Opsi Hartadinata	2026-11-19 11:25:23	2026-11-19 11:25:23	t
8	RMU	Rahn Spesial Munah	2026-11-19 11:25:23	2026-11-19 11:25:23	t
1	GEM	Gadai Emas Reguler	2026-11-11 15:35:51	2026-11-19 11:29:14	t
5	REM	Rahn Emas Reguler	2026-11-12 15:28:27	2026-11-19 11:29:14	t
6	REB	Rahn Spesial Berkah	2026-11-12 15:28:44	2026-11-19 11:29:14	t
\.


--
-- Data for Name: rate_limits; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.rate_limits (id, company_id, product_id, level, min_rate, max_rate, created_at, updated_at) FROM stdin;
1	1	1	kepala_cabang	1.80	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
2	1	1	area_manager	1.70	1.79	2026-11-11 15:35:51	2026-11-11 15:35:51
3	1	1	gm_direktur_utama	1.00	1.69	2026-11-11 15:35:51	2026-11-11 15:35:51
4	1	2	kepala_cabang	1.35	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
5	1	2	area_manager	1.30	1.34	2026-11-11 15:35:51	2026-11-11 15:35:51
6	1	2	gm_direktur_utama	1.00	1.29	2026-11-11 15:35:51	2026-11-11 15:35:51
7	1	3	kepala_cabang	1.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
8	1	3	area_manager	0.60	0.99	2026-11-11 15:35:51	2026-11-11 15:35:51
9	1	3	gm_direktur_utama	0.10	0.59	2026-11-11 15:35:51	2026-11-11 15:35:51
10	1	4	kepala_cabang	8.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
11	1	4	area_manager	7.50	7.99	2026-11-11 15:35:51	2026-11-11 15:35:51
12	1	4	gm_direktur_utama	7.00	7.49	2026-11-11 15:35:51	2026-11-11 15:35:51
13	2	1	kepala_cabang	1.80	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
16	2	2	kepala_cabang	1.35	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
17	2	2	area_manager	1.30	1.34	2026-11-11 15:35:51	2026-11-11 15:35:51
18	2	2	gm_direktur_utama	1.00	1.29	2026-11-11 15:35:51	2026-11-11 15:35:51
19	2	3	kepala_cabang	1.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
20	2	3	area_manager	0.60	0.99	2026-11-11 15:35:51	2026-11-11 15:35:51
21	2	3	gm_direktur_utama	0.10	0.59	2026-11-11 15:35:51	2026-11-11 15:35:51
22	2	4	kepala_cabang	8.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
23	2	4	area_manager	7.50	7.99	2026-11-11 15:35:51	2026-11-11 15:35:51
24	2	4	gm_direktur_utama	7.00	7.49	2026-11-11 15:35:51	2026-11-11 15:35:51
25	3	1	kepala_cabang	1.80	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
26	3	1	area_manager	1.70	1.79	2026-11-11 15:35:51	2026-11-11 15:35:51
27	3	1	gm_direktur_utama	1.00	1.69	2026-11-11 15:35:51	2026-11-11 15:35:51
28	3	2	kepala_cabang	1.35	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
29	3	2	area_manager	1.30	1.34	2026-11-11 15:35:51	2026-11-11 15:35:51
30	3	2	gm_direktur_utama	1.00	1.29	2026-11-11 15:35:51	2026-11-11 15:35:51
31	3	3	kepala_cabang	1.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
32	3	3	area_manager	0.60	0.99	2026-11-11 15:35:51	2026-11-11 15:35:51
33	3	3	gm_direktur_utama	0.10	0.59	2026-11-11 15:35:51	2026-11-11 15:35:51
34	3	4	kepala_cabang	8.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
35	3	4	area_manager	7.50	7.99	2026-11-11 15:35:51	2026-11-11 15:35:51
36	3	4	gm_direktur_utama	7.00	7.49	2026-11-11 15:35:51	2026-11-11 15:35:51
37	4	1	kepala_cabang	1.80	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
38	4	1	area_manager	1.70	1.79	2026-11-11 15:35:51	2026-11-11 15:35:51
39	4	1	gm_direktur_utama	1.00	1.69	2026-11-11 15:35:51	2026-11-11 15:35:51
40	4	2	kepala_cabang	1.35	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
41	4	2	area_manager	1.30	1.34	2026-11-11 15:35:51	2026-11-11 15:35:51
42	4	2	gm_direktur_utama	1.00	1.29	2026-11-11 15:35:51	2026-11-11 15:35:51
43	4	3	kepala_cabang	1.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
44	4	3	area_manager	0.60	0.99	2026-11-11 15:35:51	2026-11-11 15:35:51
45	4	3	gm_direktur_utama	0.10	0.59	2026-11-11 15:35:51	2026-11-11 15:35:51
46	4	4	kepala_cabang	8.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
47	4	4	area_manager	7.50	7.99	2026-11-11 15:35:51	2026-11-11 15:35:51
48	4	4	gm_direktur_utama	7.00	7.49	2026-11-11 15:35:51	2026-11-11 15:35:51
50	5	1	area_manager	1.70	1.79	2026-11-11 15:35:51	2026-11-11 15:35:51
51	5	1	gm_direktur_utama	1.00	1.69	2026-11-11 15:35:51	2026-11-11 15:35:51
52	5	2	kepala_cabang	1.35	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
53	5	2	area_manager	1.30	1.34	2026-11-11 15:35:51	2026-11-11 15:35:51
54	5	2	gm_direktur_utama	1.00	1.29	2026-11-11 15:35:51	2026-11-11 15:35:51
55	5	3	kepala_cabang	1.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
56	5	3	area_manager	0.60	0.99	2026-11-11 15:35:51	2026-11-11 15:35:51
57	5	3	gm_direktur_utama	0.10	0.59	2026-11-11 15:35:51	2026-11-11 15:35:51
58	5	4	kepala_cabang	8.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
59	5	4	area_manager	7.50	7.99	2026-11-11 15:35:51	2026-11-11 15:35:51
60	5	4	gm_direktur_utama	7.00	7.49	2026-11-11 15:35:51	2026-11-11 15:35:51
61	6	1	kepala_cabang	1.80	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
62	6	1	area_manager	1.70	1.79	2026-11-11 15:35:51	2026-11-11 15:35:51
63	6	1	gm_direktur_utama	1.00	1.69	2026-11-11 15:35:51	2026-11-11 15:35:51
64	6	2	kepala_cabang	1.35	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
65	6	2	area_manager	1.30	1.34	2026-11-11 15:35:51	2026-11-11 15:35:51
66	6	2	gm_direktur_utama	1.00	1.29	2026-11-11 15:35:51	2026-11-11 15:35:51
67	6	3	kepala_cabang	1.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
68	6	3	area_manager	0.60	0.99	2026-11-11 15:35:51	2026-11-11 15:35:51
69	6	3	gm_direktur_utama	0.10	0.59	2026-11-11 15:35:51	2026-11-11 15:35:51
70	6	4	kepala_cabang	8.00	\N	2026-11-11 15:35:51	2026-11-11 15:35:51
71	6	4	area_manager	7.50	7.99	2026-11-11 15:35:51	2026-11-11 15:35:51
72	6	4	gm_direktur_utama	7.00	7.49	2026-11-11 15:35:51	2026-11-11 15:35:51
49	5	1	kepala_cabang	1.90	\N	2026-11-11 15:35:51	2026-11-12 10:09:45
15	2	1	gm_direktur_utama	1.00	1.79	2026-11-11 15:35:51	2026-11-12 13:20:40
\.


--
-- Data for Name: signatures; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.signatures (id, submission_id, approval_step_id, user_id, action, signer_name, signer_position, image_path, verification_code, signed_at, created_at, updated_at) FROM stdin;
1	1	\N	23	mengajukan	Delis Meilinda Putri Ibrahim	Kepala Cabang Kopo Sayati	signatures/5987b293-249d-4803-b386-13d087942ee0.png	HKHKN63WRUYFSNXSCYKMIZMO	2026-11-12 13:25:59	2026-11-12 13:25:59	2026-11-12 13:25:59
2	1	1	22	menyetujui	Syarif Hidayathaullah	Area Manager GCDA Bandung Raya	signatures/6132e143-9d13-4363-83d1-3afa8fc65fe2.png	KZ7VNSXCECIXSFAR8O5LJMBE	2026-11-12 13:30:03	2026-11-12 13:30:03	2026-11-12 13:30:03
3	1	2	18	menyetujui	Suyat	Direktur PT. Gadai Cahaya Dana Abadi	signatures/498ecfe7-0ff7-4700-9e7d-6c98c2f7b8d1.png	7ALUOFYTK3MHEFHPRQQY3ZID	2026-11-12 13:31:54	2026-11-12 13:31:54	2026-11-12 13:31:54
4	1	3	19	menyetujui	Teguh Sutejo	GM Sales & Distribution	signatures/3d462c64-fb16-4246-a8ef-677541576ebf.png	OJKDZKNHBKFHE741X0UUKBNT	2026-11-12 13:35:09	2026-11-12 13:35:09	2026-11-12 13:35:09
5	1	4	20	menyetujui	Beny Witjaksono	Direktur Utama PT. Gemilang Hartadinata Abadi	signatures/b3aa70c7-7cb9-4dba-8b2c-333233e7ecbc.png	HOGF2MR8AZDQ7T9P0T6UE5AB	2026-11-12 13:38:22	2026-11-12 13:38:22	2026-11-12 13:38:22
6	2	\N	23	mengajukan	Delis Meilinda Putri Ibrahim	Kepala Cabang Kopo Sayati	signatures/1e85b271-e8b3-456d-8a35-91daa292f2cd.png	SF474LHLOSDZ9EZWFVC8XS9A	2026-11-12 16:00:45	2026-11-12 16:00:45	2026-11-12 16:00:45
7	2	5	22	menyetujui	Syarif Hidayathaullah	Area Manager GCDA Bandung Raya	signatures/497b1cc7-c9f5-41a4-8b7f-2eee146b26fa.png	3O8FBTN6MY3PCBEBP4HQZHEL	2026-11-12 16:15:19	2026-11-12 16:15:19	2026-11-12 16:15:19
8	2	6	18	menyetujui	Suyat	Direktur PT. Gadai Cahaya Dana Abadi	signatures/cd8f7267-b4ee-4064-b16d-21d48d46416d.png	PSQR54YKD1H6MCXP5BD8URBV	2026-11-12 16:23:36	2026-11-12 16:23:36	2026-11-12 16:23:36
9	2	7	19	menyetujui	Teguh Sutejo	GM Sales & Distribution	signatures/51a5f2a0-eebf-4454-b339-da147bd46fa6.png	TDNS2HNVPCZRSVG8NJTQUMFS	2026-11-12 16:24:53	2026-11-12 16:24:53	2026-11-12 16:24:53
10	2	8	20	menyetujui	Beny Witjaksono	Direktur Utama PT. Gemilang Hartadinata Abadi	signatures/9cbf8d3b-6705-4d31-bb2b-18aca21e0310.png	U9KAXV9XBPFKJLLJWPJV0CKS	2026-11-12 16:25:39	2026-11-12 16:25:39	2026-11-12 16:25:39
11	3	\N	23	mengajukan	Delis Meilinda Putri Ibrahim	Kepala Cabang Kopo Sayati	signatures/0f0a716a-a54a-4ec8-aaee-bbe3f86392b9.png	IX7BPSTOYY3EUZPPCHVSJHAT	2026-12-04 10:21:14	2026-12-04 10:21:14	2026-12-04 10:21:14
12	3	9	22	menyetujui	Syarif Hidayathaullah	Area Manager GCDA Bandung Raya	signatures/c7ec237e-8a29-4e78-be87-18f8180d9dbc.png	WRAS2V50KBYTNBPDQMZJKJTI	2026-12-04 10:27:41	2026-12-04 10:27:41	2026-12-04 10:27:41
\.


--
-- Data for Name: stle_values; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.stle_values (id, company_id, value, effective_from, created_at, updated_at) FROM stdin;
1	1	2125000.00	2026-10-01	2026-11-11 15:35:51	2026-11-11 15:35:51
2	2	2125000.00	2026-10-01	2026-11-11 15:35:51	2026-11-11 15:35:51
3	3	2125000.00	2026-10-01	2026-11-11 15:35:51	2026-11-11 15:35:51
4	4	2125000.00	2026-10-01	2026-11-11 15:35:51	2026-11-11 15:35:51
5	5	2125000.00	2026-10-01	2026-11-11 15:35:51	2026-11-11 15:35:51
6	6	2125000.00	2026-10-01	2026-11-11 15:35:51	2026-11-11 15:35:51
7	2	2140000.00	2026-11-12	2026-11-12 13:17:22	2026-11-12 13:17:22
\.


--
-- Data for Name: submission_active_loans; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.submission_active_loans (id, submission_id, disbursed_on, sbg_number, amount, sort_order, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: submission_attachments; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.submission_attachments (id, submission_id, type, path, original_name, mime, size, created_at, updated_at) FROM stdin;
1	1	fg_baru	lampiran/1/GjPYkYZUEZBy8nT3TIGtAu2Sgjsqcg5eYgNIWkfQ.jpg	fg 1.jpeg	image/jpeg	23017	2026-11-12 13:23:14	2026-11-12 13:23:14
2	1	foto_jaminan	lampiran/1/0sPq17iMgNZWBvC4iSMXrLDDa6hLw8Yw29SswHkG.jpg	brg jaminan.jpeg	image/jpeg	25577	2026-11-12 13:23:31	2026-11-12 13:23:31
3	1	ktp	lampiran/1/pqPcfrv2rq7XGMQTaQ6ajglqzeZDh16i4eVGrCIF.jpg	ktpA01001-25-00112.jpeg	image/jpeg	101607	2026-11-12 13:24:14	2026-11-12 13:24:14
4	1	hasil_taksiran	lampiran/1/xZFYp1AyZYn8ttZJyLhuPuKOuG42wZ6Z0ELbB6sZ.png	hasil taksiran.png	image/png	4283	2026-11-12 13:25:08	2026-11-12 13:25:08
5	2	fg_baru	lampiran/2/S0C9E5ekM9SX9Z0sqkEm1Vr4BGQW7jJnA7dwYNBu.jpg	fg 2.jpeg	image/jpeg	206788	2026-11-12 15:46:11	2026-11-12 15:46:11
7	2	ktp	lampiran/2/3JWGE3GZ9EhECeDul4BOHBG5yvkopdzR9DIzZ5SC.png	ktpA01002-25-00856.png	image/png	226336	2026-11-12 15:48:49	2026-11-12 15:48:49
8	2	foto_jaminan	lampiran/2/eakQKndMK71ZjY1SyDi5696FWHLwBG6oRnqP9eMJ.jpg	foto 2.jpeg	image/jpeg	21833	2026-11-12 15:49:06	2026-11-12 15:49:06
9	2	hasil_taksiran	lampiran/2/B7GARI1fcKLB0ZOYETVHGdtOkJFynd06ZKT7aK32.png	hasil taksiran.png	image/png	4283	2026-11-12 15:49:40	2026-11-12 15:49:40
10	2	sbg_lama	lampiran/2/wB5CqnBdMjQf8ZK8xpiexPiLlAEcwnvwJvtskMwf.png	sbg1.png	image/png	91235	2026-11-12 16:00:15	2026-11-12 16:00:15
11	3	fg_baru	lampiran/3/aUMfu9ybcGkcVftf4EBHGEZBbzea06qcy49T6THl.png	sample foto.png	image/png	46528	2026-12-04 09:37:55	2026-12-04 09:37:55
12	3	ktp	lampiran/3/dVWGPXoeIm0HU29swZklsV7q3IQnrh4x3JhecWiU.png	sample foto.png	image/png	46528	2026-12-04 09:38:30	2026-12-04 09:38:30
13	3	foto_jaminan	lampiran/3/uE64951QDvGbAe8yxpx1QiVpn66ofvOHBfTVJ2Pq.jpg	22a298f9-68d2-4c9c-8414-37544d85de51.jpg	image/jpeg	53607	2026-12-04 09:39:18	2026-12-04 09:39:18
14	3	hasil_taksiran	lampiran/3/7LCTw3lmPPgkfnQszf7jNyyALiZMvYKVenl3Qklc.png	sample foto.png	image/png	46528	2026-12-04 09:39:54	2026-12-04 09:39:54
\.


--
-- Data for Name: submission_collaterals; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.submission_collaterals (id, submission_id, collateral_category_id, description, karat, appraisal, sort_order, created_at, updated_at, max_karat, net_weight, quantity, unit, gross_weight) FROM stdin;
2	1	1	12 PCS EMASKU 24 KRT BERAT 30 GRAM/30 GRAM	\N	64200000.00	1	2026-11-12 13:21:54	2026-11-12 13:21:54	24	\N	1	pcs	\N
3	2	1	EMASKU	24	21400000.00	1	2026-11-12 15:45:44	2026-11-12 15:45:44	24	10.00	1	pcs	10.00
4	2	1	EMASKU	24	21400000.00	2	2026-11-12 15:45:44	2026-11-12 15:45:44	24	10.00	1	pcs	10.00
9	3	1	EMASKU	24	10700000.00	1	2026-12-04 09:40:27	2026-12-04 09:40:27	24	5.00	1	pcs	5.00
10	3	1	EMASKU	24	21400000.00	2	2026-12-04 09:40:27	2026-12-04 09:40:27	24	10.00	1	pcs	10.00
\.


--
-- Data for Name: submission_logs; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.submission_logs (id, submission_id, user_id, action, note, created_at) FROM stdin;
1	1	23	draf_dibuat	\N	2026-11-12 13:17:45
2	1	23	draf_diubah	\N	2026-11-12 13:21:54
3	1	23	diajukan	Rute: Area Manager → Direktur PT GCDA → GM Sales & Distribution → Direktur Utama	2026-11-12 13:25:59
4	1	22	disetujui	Area Manager: setuju	2026-11-12 13:30:03
5	1	18	disetujui	Direktur PT GCDA	2026-11-12 13:31:54
6	1	19	disetujui	GM Sales & Distribution	2026-11-12 13:35:09
7	1	20	disetujui	Direktur Utama	2026-11-12 13:38:22
8	1	\N	selesai	Semua level approval sudah menyetujui.	2026-11-12 13:38:22
9	1	23	sbg_diperbarui	GEM-A01002-2601108	2026-11-12 13:39:24
10	1	23	arsip_diunduh	\N	2026-11-12 13:39:47
11	1	1	arsip_diunduh	\N	2026-11-12 13:58:10
12	2	23	draf_dibuat	\N	2026-11-12 15:45:44
13	2	23	diajukan	Rute: Area Manager → Direktur PT GCDA → GM Sales & Distribution → Direktur Utama	2026-11-12 16:00:45
14	2	22	disetujui	Area Manager	2026-11-12 16:15:19
15	2	18	disetujui	Direktur PT GCDA	2026-11-12 16:23:36
16	2	19	disetujui	GM Sales & Distribution	2026-11-12 16:24:53
17	2	20	disetujui	Direktur Utama	2026-11-12 16:25:39
18	2	\N	selesai	Semua level approval sudah menyetujui.	2026-11-12 16:25:39
19	2	23	sbg_diperbarui	GEM-A01002-2601097	2026-11-12 16:34:40
20	2	23	arsip_diunduh	\N	2026-11-17 13:09:05
21	1	\N	pdf_dibuat_ulang	PDF final dibuat ulang dengan format memo terbaru; isi dan tanda tangan tidak berubah.	2026-11-17 13:50:46
22	2	\N	pdf_dibuat_ulang	PDF final dibuat ulang dengan format memo terbaru; isi dan tanda tangan tidak berubah.	2026-11-17 13:50:49
23	2	1	arsip_diunduh	\N	2026-11-17 13:56:46
24	1	\N	pdf_dibuat_ulang	PDF final dibuat ulang dengan format memo terbaru; isi dan tanda tangan tidak berubah.	2026-11-19 11:30:51
25	2	\N	pdf_dibuat_ulang	PDF final dibuat ulang dengan format memo terbaru; isi dan tanda tangan tidak berubah.	2026-11-19 11:30:52
26	2	1	arsip_diunduh	\N	2026-12-03 16:49:55
27	2	1	arsip_diunduh	\N	2026-12-03 16:50:01
28	2	1	arsip_diunduh	\N	2026-12-03 16:52:40
29	2	23	arsip_diunduh	\N	2026-12-04 09:24:10
30	3	23	draf_dibuat	\N	2026-12-04 09:32:36
31	3	23	draf_diubah	\N	2026-12-04 09:36:33
32	3	23	draf_diubah	\N	2026-12-04 09:40:27
33	3	23	diajukan	Rute: Area Manager	2026-12-04 10:21:14
34	3	22	disetujui	Area Manager	2026-12-04 10:27:41
35	3	\N	selesai	Semua level approval sudah menyetujui.	2026-12-04 10:27:41
36	3	23	arsip_diunduh	\N	2026-12-04 10:30:44
\.


--
-- Data for Name: submissions; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.submissions (id, number, company_id, branch_id, created_by, submitted_by, status, current_sequence, deviation_types, transaction_type, product_id, customer_name, customer_address, disbursement, total_outstanding, appraisal, stle, loan_limit_normal, ltv_normal, ltv_requested, rate_normal, rate_requested, existing_facility, reasons, route_level, requires_wet_signature, wet_signature_path, wet_signature_uploaded_by, wet_signature_uploaded_at, sbg_number, sbg_updated_by, sbg_updated_at, submitted_at, finished_at, final_pdf_path, created_at, updated_at, archive_reminded_at, admin_fee_normal, admin_fee_requested) FROM stdin;
2	DEV/2611/A01002/002	2	5	23	23	disetujui	\N	["limit","rate"]	perpanjangan	1	TEGUH SUTEJO	TOPAZ RECIDENCE , NO.10 , KEC.BALEENDAH,KEL.RANCAMANYAR,KAB.BANDUNG,JAWA BARAT	41160000.00	\N	42800000.00	2140000.00	25000000.00	98.00	\N	1.80	1.60	\N	["Nasabah Merupakan nasabah aktif yang tidak pernah terlambat membayar pinjaman baik perpanjangan ataupun pelunasan gadai"]	gm_direktur_utama	f	\N	\N	\N	GEM-A01002-2601097	23	2026-11-12 16:34:40	2026-11-12 16:00:45	2026-11-12 16:25:39	arsip/2/DEV-2611-A01002-002.pdf	2026-11-12 15:45:44	2026-11-13 09:39:44	2026-11-13 09:39:44	\N	\N
1	DEV/2611/A01002/001	2	5	23	23	disetujui	\N	["limit","rate"]	gadai_baru	1	MOURME TARUNA HALIM	JL SALAK NO 9 RT 2 RW , Kel. CAWANG, Kec. JATINEGARA, JAKARTA, DKI, 44444	62916000.00	0.00	64200000.00	0.00	25000000.00	98.00	0.00	1.80	1.70	\N	["Nasabah merupakan nasabah aktif yang menggadai tidak pernah mengalami penunggakan atau terlambat membayar"]	gm_direktur_utama	f	\N	\N	\N	GEM-A01002-2601108	23	2026-11-12 13:39:24	2026-11-12 13:25:59	2026-11-12 13:38:22	arsip/1/DEV-2611-A01002-001.pdf	2026-11-12 13:17:45	2026-11-12 13:39:24	\N	\N	\N
3	DEV/2612/A01002/001	2	5	23	23	disetujui	\N	["limit"]	gadai_baru	1	MOURME TARUNA HALIM	JL SALAK NO 9 RT 2 RW , Kel. CAWANG, Kec. JATINEGARA, JAKARTA, DKI, 44444	26000000.00	0.00	32100000.00	2140000.00	25000000.00	98.00	\N	1.80	\N	\N	["deviasi limit"]	area_manager	f	\N	\N	\N	\N	\N	\N	2026-12-04 10:21:09	2026-12-04 10:27:41	arsip/3/DEV-2612-A01002-001.pdf	2026-12-04 09:32:36	2026-12-04 10:27:49	\N	150000.00	\N
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (id, name, password, remember_token, created_at, updated_at, username, role, "position", company_id, area_id, branch_id, is_alternate, is_active, failed_attempts, locked_at, secondary_role, secondary_position, signature_path, must_change_password, password_changed_at, signing_order) FROM stdin;
22	Syarif Hidayathaullah	$2y$12$mJjTb/9ud0T.5Hyzla.bVubw1XVEBJOICAP1g7uUpQCr6C5Guj0Ky	\N	2026-11-12 11:35:40	2026-12-04 08:58:44	syarif_h	area_manager	Area Manager GCDA Bandung Raya	2	3	\N	f	t	0	\N	\N	\N	\N	f	\N	\N
21	Ernawati Trikusuma Wardhani	$2y$12$vUJOAs8mbWhDfAvK8c9mFeCA3fWfVBg5nxpIzkhU/40G6D.lgmHlK	\N	2026-11-12 11:33:15	2026-11-12 11:33:15	ernawati_t	direktur_keuangan	Direktur Keuangan PT. Gemilang Hartadinata Abadi	\N	\N	\N	f	t	0	\N	\N	\N	\N	f	\N	\N
19	Teguh Sutejo	$2y$12$Cq6frY16SGpG84YTpe8X1.rtTTV6MnY27FspqiGw0jOP3ZnDWKMk2	\N	2026-11-12 11:30:27	2026-12-04 08:58:52	teguh_s	gm_sd	\N	\N	\N	\N	f	t	0	\N	\N	\N	\N	f	\N	\N
20	Beny Witjaksono	$2y$12$tewo/PY.4frL5DNqLil8PejsYHKYdqmtEfy4kpZljwl.9CNwoGLBq	\N	2026-11-12 11:31:52	2026-12-04 08:59:11	beny_w	direktur_utama	Direktur Utama PT. Gemilang Hartadinata Abadi	\N	\N	\N	f	t	0	\N	\N	\N	\N	f	\N	\N
24	I Gede Giftha Ariawiguna	$2y$12$ZnnAowyT/k.nYCXexJ4GQ.1PR1oauQMuDpNiD3mfUri/cRb2TOdlK	\N	2026-11-12 12:33:02	2026-12-04 08:59:38	gede_giftha	area_operation_manager	Area Operation Manager GCDA Bandung Raya	2	3	\N	t	f	0	\N	\N	\N	\N	f	\N	\N
18	Suyat	$2y$12$s5MrThckkpaFFFakJWYGr.JXAE05x49gr5d8TzySSTlMmM7WqWGSy	\N	2026-11-12 11:14:21	2026-12-08 13:19:01	suyat	direktur_pt	Direktur Utama	2	\N	\N	f	t	0	\N	gm_sd	GM Operasional	\N	f	\N	1
23	Delis Meilinda Putri Ibrahim	$2y$12$klHIEGwS8vpZ9HjXPB1LferfkHEq8Nysl4WIdHEMLp72uruOddZ9C	\N	2026-11-12 12:00:50	2026-12-08 13:24:47	delis_m	kepala_cabang	Kepala Cabang Kopo Sayati	2	3	5	f	t	0	\N	\N	\N	user-signatures/c463b9eb-55c3-4de5-9d6f-901878998485.png	f	2026-12-08 13:24:47	\N
25	Litan	$2y$12$/69848zdCp47GjpbZLISVuyXTWbCQzqeWPydDXvjdEb0K6Jmg//dK	\N	2026-12-08 13:19:01	2026-12-08 14:13:12	litan	direktur_pt	Direktur	2	\N	\N	f	t	0	\N	\N	\N	user-signatures/619b5119-0df8-453d-9168-f25213f81b2b.png	f	2026-12-08 14:12:48	2
1	Natasha Fortunata	$2y$12$rRYYjPZJvF8y10vLHZiboeVP/uqTiCQ37KPvAhVglbIp189BgPZ0i	XxundGydufEioNcMxNCqQYzK7oiybdhyAxR9P7GAU5m0IitKScBMj2ilvxN7	2026-11-11 15:35:52	2026-12-10 08:48:13	natasha_f	admin	Administrator	\N	\N	\N	f	t	0	\N	\N	\N	user-signatures/bdc66884-f0ba-41c0-8046-224f527e4b5f.png	f	2026-12-10 08:48:13	\N
\.


--
-- Name: admin_fees_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.admin_fees_id_seq', 433, true);


--
-- Name: approval_positions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.approval_positions_id_seq', 7, true);


--
-- Name: approval_steps_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.approval_steps_id_seq', 9, true);


--
-- Name: archive_downloads_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.archive_downloads_id_seq', 9, true);


--
-- Name: areas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.areas_id_seq', 24, true);


--
-- Name: audit_logs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.audit_logs_id_seq', 385, true);


--
-- Name: branches_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.branches_id_seq', 162, true);


--
-- Name: collateral_categories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.collateral_categories_id_seq', 8, true);


--
-- Name: companies_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.companies_id_seq', 6, true);


--
-- Name: delegations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.delegations_id_seq', 2, true);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 1, false);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);


--
-- Name: loan_limits_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.loan_limits_id_seq', 120, true);


--
-- Name: ltv_limits_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ltv_limits_id_seq', 84, true);


--
-- Name: menu_permissions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.menu_permissions_id_seq', 249, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.migrations_id_seq', 23, true);


--
-- Name: products_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.products_id_seq', 8, true);


--
-- Name: rate_limits_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.rate_limits_id_seq', 72, true);


--
-- Name: signatures_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.signatures_id_seq', 12, true);


--
-- Name: stle_values_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stle_values_id_seq', 7, true);


--
-- Name: submission_active_loans_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.submission_active_loans_id_seq', 1, false);


--
-- Name: submission_attachments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.submission_attachments_id_seq', 14, true);


--
-- Name: submission_collaterals_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.submission_collaterals_id_seq', 10, true);


--
-- Name: submission_logs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.submission_logs_id_seq', 36, true);


--
-- Name: submissions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.submissions_id_seq', 3, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 25, true);


--
-- Name: admin_fees admin_fees_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin_fees
    ADD CONSTRAINT admin_fees_pkey PRIMARY KEY (id);


--
-- Name: approval_positions approval_positions_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_positions
    ADD CONSTRAINT approval_positions_code_unique UNIQUE (code);


--
-- Name: approval_positions approval_positions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_positions
    ADD CONSTRAINT approval_positions_pkey PRIMARY KEY (id);


--
-- Name: approval_steps approval_steps_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_steps
    ADD CONSTRAINT approval_steps_pkey PRIMARY KEY (id);


--
-- Name: archive_downloads archive_downloads_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.archive_downloads
    ADD CONSTRAINT archive_downloads_pkey PRIMARY KEY (id);


--
-- Name: areas areas_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_code_unique UNIQUE (code);


--
-- Name: areas areas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_pkey PRIMARY KEY (id);


--
-- Name: audit_logs audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id);


--
-- Name: branches branches_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_code_unique UNIQUE (code);


--
-- Name: branches branches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: collateral_categories collateral_categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.collateral_categories
    ADD CONSTRAINT collateral_categories_pkey PRIMARY KEY (id);


--
-- Name: companies companies_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_code_unique UNIQUE (code);


--
-- Name: companies companies_erp_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_erp_code_unique UNIQUE (erp_code);


--
-- Name: companies companies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_pkey PRIMARY KEY (id);


--
-- Name: delegations delegations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delegations
    ADD CONSTRAINT delegations_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: loan_limits loan_limits_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.loan_limits
    ADD CONSTRAINT loan_limits_pkey PRIMARY KEY (id);


--
-- Name: ltv_limits ltv_limits_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ltv_limits
    ADD CONSTRAINT ltv_limits_pkey PRIMARY KEY (id);


--
-- Name: menu_permissions menu_permissions_menu_role_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_permissions
    ADD CONSTRAINT menu_permissions_menu_role_unique UNIQUE (menu, role);


--
-- Name: menu_permissions menu_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_permissions
    ADD CONSTRAINT menu_permissions_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: notifications notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: products products_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_code_unique UNIQUE (code);


--
-- Name: products products_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- Name: rate_limits rate_limits_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rate_limits
    ADD CONSTRAINT rate_limits_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: signatures signatures_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.signatures
    ADD CONSTRAINT signatures_pkey PRIMARY KEY (id);


--
-- Name: signatures signatures_verification_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.signatures
    ADD CONSTRAINT signatures_verification_code_unique UNIQUE (verification_code);


--
-- Name: stle_values stle_values_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stle_values
    ADD CONSTRAINT stle_values_pkey PRIMARY KEY (id);


--
-- Name: submission_active_loans submission_active_loans_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_active_loans
    ADD CONSTRAINT submission_active_loans_pkey PRIMARY KEY (id);


--
-- Name: submission_attachments submission_attachments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_attachments
    ADD CONSTRAINT submission_attachments_pkey PRIMARY KEY (id);


--
-- Name: submission_collaterals submission_collaterals_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_collaterals
    ADD CONSTRAINT submission_collaterals_pkey PRIMARY KEY (id);


--
-- Name: submission_logs submission_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_logs
    ADD CONSTRAINT submission_logs_pkey PRIMARY KEY (id);


--
-- Name: submissions submissions_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_number_unique UNIQUE (number);


--
-- Name: submissions submissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_pkey PRIMARY KEY (id);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_username_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_unique UNIQUE (username);


--
-- Name: admin_fees_company_id_product_id_min_amount_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX admin_fees_company_id_product_id_min_amount_index ON public.admin_fees USING btree (company_id, product_id, min_amount);


--
-- Name: approval_steps_status_role_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX approval_steps_status_role_index ON public.approval_steps USING btree (status, role);


--
-- Name: approval_steps_submission_id_sequence_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX approval_steps_submission_id_sequence_index ON public.approval_steps USING btree (submission_id, sequence);


--
-- Name: archive_downloads_submission_id_counts_for_retention_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX archive_downloads_submission_id_counts_for_retention_index ON public.archive_downloads USING btree (submission_id, counts_for_retention);


--
-- Name: areas_company_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX areas_company_id_index ON public.areas USING btree (company_id);


--
-- Name: audit_logs_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_created_at_index ON public.audit_logs USING btree (created_at);


--
-- Name: audit_logs_username_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_username_index ON public.audit_logs USING btree (username);


--
-- Name: branches_area_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX branches_area_id_index ON public.branches USING btree (area_id);


--
-- Name: branches_company_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX branches_company_id_index ON public.branches USING btree (company_id);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: delegations_from_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX delegations_from_user_id_index ON public.delegations USING btree (from_user_id);


--
-- Name: delegations_to_user_id_starts_on_ends_on_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX delegations_to_user_id_starts_on_ends_on_index ON public.delegations USING btree (to_user_id, starts_on, ends_on);


--
-- Name: failed_jobs_connection_queue_failed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: loan_limits_company_id_product_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX loan_limits_company_id_product_id_index ON public.loan_limits USING btree (company_id, product_id);


--
-- Name: ltv_limits_company_id_collateral_category_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ltv_limits_company_id_collateral_category_id_index ON public.ltv_limits USING btree (company_id, collateral_category_id);


--
-- Name: notifications_notifiable_type_notifiable_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX notifications_notifiable_type_notifiable_id_index ON public.notifications USING btree (notifiable_type, notifiable_id);


--
-- Name: rate_limits_company_id_product_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX rate_limits_company_id_product_id_index ON public.rate_limits USING btree (company_id, product_id);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: signatures_submission_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX signatures_submission_id_index ON public.signatures USING btree (submission_id);


--
-- Name: stle_values_company_id_effective_from_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stle_values_company_id_effective_from_index ON public.stle_values USING btree (company_id, effective_from);


--
-- Name: submission_active_loans_submission_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submission_active_loans_submission_id_index ON public.submission_active_loans USING btree (submission_id);


--
-- Name: submission_attachments_submission_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submission_attachments_submission_id_index ON public.submission_attachments USING btree (submission_id);


--
-- Name: submission_collaterals_submission_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submission_collaterals_submission_id_index ON public.submission_collaterals USING btree (submission_id);


--
-- Name: submission_logs_submission_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submission_logs_submission_id_index ON public.submission_logs USING btree (submission_id);


--
-- Name: submissions_company_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submissions_company_id_status_index ON public.submissions USING btree (company_id, status);


--
-- Name: submissions_created_by_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submissions_created_by_index ON public.submissions USING btree (created_by);


--
-- Name: submissions_sbg_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submissions_sbg_number_index ON public.submissions USING btree (sbg_number);


--
-- Name: submissions_status_branch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submissions_status_branch_id_index ON public.submissions USING btree (status, branch_id);


--
-- Name: submissions_status_finished_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submissions_status_finished_at_index ON public.submissions USING btree (status, finished_at);


--
-- Name: submissions_updated_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX submissions_updated_at_index ON public.submissions USING btree (updated_at);


--
-- Name: users_area_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_area_id_index ON public.users USING btree (area_id);


--
-- Name: users_branch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_branch_id_index ON public.users USING btree (branch_id);


--
-- Name: users_company_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_company_id_index ON public.users USING btree (company_id);


--
-- Name: users_role_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_role_index ON public.users USING btree (role);


--
-- Name: admin_fees admin_fees_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin_fees
    ADD CONSTRAINT admin_fees_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE CASCADE;


--
-- Name: admin_fees admin_fees_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin_fees
    ADD CONSTRAINT admin_fees_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;


--
-- Name: approval_steps approval_steps_assigned_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_steps
    ADD CONSTRAINT approval_steps_assigned_user_id_foreign FOREIGN KEY (assigned_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: approval_steps approval_steps_decided_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_steps
    ADD CONSTRAINT approval_steps_decided_by_foreign FOREIGN KEY (decided_by) REFERENCES public.users(id);


--
-- Name: approval_steps approval_steps_submission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.approval_steps
    ADD CONSTRAINT approval_steps_submission_id_foreign FOREIGN KEY (submission_id) REFERENCES public.submissions(id) ON DELETE CASCADE;


--
-- Name: archive_downloads archive_downloads_submission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.archive_downloads
    ADD CONSTRAINT archive_downloads_submission_id_foreign FOREIGN KEY (submission_id) REFERENCES public.submissions(id) ON DELETE CASCADE;


--
-- Name: archive_downloads archive_downloads_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.archive_downloads
    ADD CONSTRAINT archive_downloads_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id);


--
-- Name: areas areas_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE CASCADE;


--
-- Name: audit_logs audit_logs_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: branches branches_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_area_id_foreign FOREIGN KEY (area_id) REFERENCES public.areas(id) ON DELETE CASCADE;


--
-- Name: branches branches_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE CASCADE;


--
-- Name: delegations delegations_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delegations
    ADD CONSTRAINT delegations_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: delegations delegations_from_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delegations
    ADD CONSTRAINT delegations_from_user_id_foreign FOREIGN KEY (from_user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: delegations delegations_to_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delegations
    ADD CONSTRAINT delegations_to_user_id_foreign FOREIGN KEY (to_user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: loan_limits loan_limits_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.loan_limits
    ADD CONSTRAINT loan_limits_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE CASCADE;


--
-- Name: loan_limits loan_limits_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.loan_limits
    ADD CONSTRAINT loan_limits_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;


--
-- Name: ltv_limits ltv_limits_collateral_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ltv_limits
    ADD CONSTRAINT ltv_limits_collateral_category_id_foreign FOREIGN KEY (collateral_category_id) REFERENCES public.collateral_categories(id) ON DELETE CASCADE;


--
-- Name: ltv_limits ltv_limits_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ltv_limits
    ADD CONSTRAINT ltv_limits_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE CASCADE;


--
-- Name: rate_limits rate_limits_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rate_limits
    ADD CONSTRAINT rate_limits_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE CASCADE;


--
-- Name: rate_limits rate_limits_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rate_limits
    ADD CONSTRAINT rate_limits_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;


--
-- Name: signatures signatures_approval_step_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.signatures
    ADD CONSTRAINT signatures_approval_step_id_foreign FOREIGN KEY (approval_step_id) REFERENCES public.approval_steps(id) ON DELETE SET NULL;


--
-- Name: signatures signatures_submission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.signatures
    ADD CONSTRAINT signatures_submission_id_foreign FOREIGN KEY (submission_id) REFERENCES public.submissions(id) ON DELETE CASCADE;


--
-- Name: signatures signatures_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.signatures
    ADD CONSTRAINT signatures_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id);


--
-- Name: stle_values stle_values_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stle_values
    ADD CONSTRAINT stle_values_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE CASCADE;


--
-- Name: submission_active_loans submission_active_loans_submission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_active_loans
    ADD CONSTRAINT submission_active_loans_submission_id_foreign FOREIGN KEY (submission_id) REFERENCES public.submissions(id) ON DELETE CASCADE;


--
-- Name: submission_attachments submission_attachments_submission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_attachments
    ADD CONSTRAINT submission_attachments_submission_id_foreign FOREIGN KEY (submission_id) REFERENCES public.submissions(id) ON DELETE CASCADE;


--
-- Name: submission_collaterals submission_collaterals_collateral_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_collaterals
    ADD CONSTRAINT submission_collaterals_collateral_category_id_foreign FOREIGN KEY (collateral_category_id) REFERENCES public.collateral_categories(id);


--
-- Name: submission_collaterals submission_collaterals_submission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_collaterals
    ADD CONSTRAINT submission_collaterals_submission_id_foreign FOREIGN KEY (submission_id) REFERENCES public.submissions(id) ON DELETE CASCADE;


--
-- Name: submission_logs submission_logs_submission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_logs
    ADD CONSTRAINT submission_logs_submission_id_foreign FOREIGN KEY (submission_id) REFERENCES public.submissions(id) ON DELETE CASCADE;


--
-- Name: submission_logs submission_logs_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submission_logs
    ADD CONSTRAINT submission_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: submissions submissions_branch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id);


--
-- Name: submissions submissions_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id);


--
-- Name: submissions submissions_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: submissions submissions_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: submissions submissions_sbg_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_sbg_updated_by_foreign FOREIGN KEY (sbg_updated_by) REFERENCES public.users(id);


--
-- Name: submissions submissions_submitted_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_submitted_by_foreign FOREIGN KEY (submitted_by) REFERENCES public.users(id);


--
-- Name: submissions submissions_wet_signature_uploaded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.submissions
    ADD CONSTRAINT submissions_wet_signature_uploaded_by_foreign FOREIGN KEY (wet_signature_uploaded_by) REFERENCES public.users(id);


--
-- Name: users users_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_area_id_foreign FOREIGN KEY (area_id) REFERENCES public.areas(id) ON DELETE SET NULL;


--
-- Name: users users_branch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id) ON DELETE SET NULL;


--
-- Name: users users_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.companies(id) ON DELETE SET NULL;


--
-- PostgreSQL database dump complete
--

\unrestrict EYHn1COk2WeMwfTz931uEmVG2U7OkObdAz4eomawh5H8aTNtnUlALPQWPCmphMJ

