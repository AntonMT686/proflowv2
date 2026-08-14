#!/usr/bin/env python3
"""
Design Document Generator for ProFlow
Usage: python generate_design_doc.py <json_input_file> <output_file>

JSON input format:
{
    "template_path": "path/to/template.docx",
    "output_path": "path/to/output.docx",
    "project_name": "ProFlow",
    "project_code": "PFL-001",
    "design_id": "DD-001",
    "design_title": "Login Module",
    "design_version": "1.0",
    "design_status": "Draft",
    "author_name": "Admin",
    "generated_date": "2026-08-05",
    "sections": {
        "INTRODUCTION_CONTENT": "Introduction text here...",
        "SYSTEM_OVERVIEW_CONTENT": "System overview text...",
        ...
    },
    "traceability_rows": [
        {"req_id": "REQ-001", "title": "Login", "artifact": "Login Diagram", "link_type": "implements"}
    ]
}
"""

import sys
import json
import os
import re
from docx import Document
from docx.shared import Pt, Inches
from docx.enum.text import WD_ALIGN_PARAGRAPH


def replace_placeholder_in_paragraph(paragraph, replacements):
    """Replace {{PLACEHOLDER}} in a paragraph, handling split runs."""
    full_text = paragraph.text
    if '{{' not in full_text:
        return False

    changed = False
    for key, value in replacements.items():
        placeholder = '{{' + key + '}}'
        if placeholder in full_text:
            full_text = full_text.replace(placeholder, str(value))
            changed = True

    if not changed:
        return False

    # Clear all runs and set new text
    if paragraph.runs:
        # Preserve formatting of first run
        first_run = paragraph.runs[0]
        font_name = first_run.font.name
        font_size = first_run.font.size
        bold = first_run.font.bold
        italic = first_run.font.italic

        # Remove all runs except first
        for run in paragraph.runs[1:]:
            run.text = ''
        first_run.text = full_text

        # Restore formatting
        if font_name:
            first_run.font.name = font_name
        if font_size:
            first_run.font.size = font_size
        if bold is not None:
            first_run.font.bold = bold
        if italic is not None:
            first_run.font.italic = italic
    else:
        paragraph.text = full_text

    return True


def replace_in_table(table, replacements):
    """Replace placeholders in table cells."""
    for row in table.rows:
        for cell in row.cells:
            for paragraph in cell.paragraphs:
                replace_placeholder_in_paragraph(paragraph, replacements)


def generate_document(config):
    """Main document generation function."""
    template_path = config.get('template_path')
    output_path = config['output_path']

    # Build replacements map
    replacements = {
        'PROJECT_NAME': config.get('project_name', ''),
        'PROJECT_CODE': config.get('project_code', ''),
        'DESIGN_ID': config.get('design_id', ''),
        'DESIGN_TITLE': config.get('design_title', ''),
        'DESIGN_VERSION': config.get('design_version', '1.0'),
        'DESIGN_STATUS': config.get('design_status', 'draft'),
        'GENERATED_DATE': config.get('generated_date', ''),
        'AUTHOR_NAME': config.get('author_name', ''),
    }

    # Add section content
    sections = config.get('sections', {})
    for key, value in sections.items():
        replacements[key] = value

    # Add traceability rows as formatted text
    trace_rows = config.get('traceability_rows', [])
    if trace_rows:
        trace_text = '\n'.join([
            f"{r['req_id']}\t{r['title']}\t{r['artifact']}\t{r['link_type']}"
            for r in trace_rows
        ])
    else:
        trace_text = 'No requirements linked yet.'
    replacements['TRACEABILITY_ROWS'] = trace_text

    # Load template or create new document
    if template_path and os.path.exists(template_path):
        doc = Document(template_path)
    else:
        doc = Document()
        # Add basic structure
        doc.add_heading('Design Document', 0)

    # Replace placeholders in all paragraphs
    for paragraph in doc.paragraphs:
        replace_placeholder_in_paragraph(paragraph, replacements)

    # Replace placeholders in all tables
    for table in doc.tables:
        replace_in_table(table, replacements)

    # Replace placeholders in headers/footers
    for section in doc.sections:
        for paragraph in section.header.paragraphs:
            replace_placeholder_in_paragraph(paragraph, replacements)
        for paragraph in section.footer.paragraphs:
            replace_placeholder_in_paragraph(paragraph, replacements)

    # Save document
    os.makedirs(os.path.dirname(output_path), exist_ok=True)
    doc.save(output_path)

    file_size = os.path.getsize(output_path)
    print(json.dumps({
        'success': True,
        'output_path': output_path,
        'file_size': file_size,
        'message': f'Document generated successfully ({file_size} bytes)'
    }))
    return True


if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(json.dumps({'success': False, 'error': 'Usage: python generate_design_doc.py <json_file>'}))
        sys.exit(1)

    json_file = sys.argv[1]

    try:
        with open(json_file, 'r', encoding='utf-8') as f:
            config = json.load(f)
        generate_document(config)
    except Exception as e:
        print(json.dumps({'success': False, 'error': str(e)}))
        sys.exit(1)
