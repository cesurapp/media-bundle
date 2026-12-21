<?php

namespace Cesurapp\MediaBundle\EventListener;

use Cesurapp\MediaBundle\Entity\Media;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;

/**
 * Gives an entity read from the second-level cache managed media back.
 *
 * The cache serializes a media column's lazy references, which keep their id alone: the copies it returns can neither
 * load themselves nor be removed. Read from the database, the references are managed already and stay the same objects.
 */
#[AsDoctrineListener(event: Events::postLoad)]
class MediaReferenceListener
{
    public function postLoad(PostLoadEventArgs $event): void
    {
        $entity = $event->getObject();
        $em = $event->getObjectManager();
        $metadata = $em->getClassMetadata($entity::class);

        foreach ($metadata->fieldMappings as $field => $mapping) {
            if ('media' !== $mapping->type || !$medias = $metadata->getFieldValue($entity, $field)) {
                continue;
            }

            $medias = array_map(static fn (Media $media) => $em->getReference(Media::class, $media->getId()), $medias);
            $metadata->setFieldValue($entity, $field, $medias);
            // The value it was loaded with, or the next flush would take the swap for a change
            $em->getUnitOfWork()->setOriginalEntityProperty(spl_object_id($entity), $field, $medias);
        }
    }
}
