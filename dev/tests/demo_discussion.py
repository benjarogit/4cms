"""Exercise the optional discussion seed using connection-local temporary tables."""

from pathlib import Path
import sys

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from baseline_smoke import query, require
from demo_gallery import MARKER, demo_discussion_sql, sql_text, verify_local_stack


def main():
    verify_local_stack()
    schema = f"""
        CREATE TEMPORARY TABLE discussion_categories LIKE 4images_categories;
        CREATE TEMPORARY TABLE discussion_images LIKE 4images_images;
        CREATE TEMPORARY TABLE discussion_comments LIKE 4images_comments;
        INSERT INTO discussion_categories (cat_id,cat_name,cat_description)
            VALUES (81,'Form und Farbe',{sql_text(MARKER + 'test')});
        INSERT INTO discussion_images
            (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_active,image_allow_comments)
            VALUES (19,81,'Test','','','weave.jpg',1,1);
    """
    seed = demo_discussion_sql(81).replace('4images_', 'discussion_')
    check = """
        SELECT image_comments,(SELECT COUNT(*) FROM discussion_comments),
            (SELECT COUNT(*) FROM discussion_comments WHERE comment_headline IN ('Edited','Existing'))
        FROM discussion_images WHERE image_id=19;
    """
    existing = """
        INSERT INTO discussion_comments (image_id,user_id,user_name,comment_headline,comment_text)
            VALUES (19,-1,'Guest','Existing','Body');
        UPDATE discussion_images SET image_comments=1;
    """
    cases = [
        ('repeat', seed + seed, '19', '2\t2\t0'),
        ('counter recovery', seed + 'UPDATE discussion_images SET image_comments=0;' + seed, '19', '2\t2\t0'),
        ('edited', seed + "UPDATE discussion_comments SET comment_headline='Edited';" + seed, '0', '2\t2\t2'),
        ('existing', existing + seed, '0', '1\t1\t1'),
    ]
    for name, statements, result, counts in cases:
        rows = query(schema + statements + check).splitlines()
        require(rows[-2:] == [result, counts], f"Unexpected discussion state after {name}.")
        print(name, "passed")


if __name__ == "__main__":
    main()
